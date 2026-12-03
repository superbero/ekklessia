<?php
declare(strict_types=1);

// ============================================================
// Logique de la brique Modules.
// Ici le module n'est pas le « module en cours » (Administration) mais
// le module qu'on gère : son id est donc bien le premier paramètre.
// ============================================================

const MODULES_TYPES = ['service' => 'Service', 'groupe' => 'Groupe'];

/**
 * Tous les modules que l'on peut gérer (Administration exclu : ses briques
 * sont fixes et posées par migration), avec leur nombre de membres
 * et leurs responsables.
 */
function modules_lister(): array
{
    $modules = base()->query(
        "SELECT m.id, m.nom, m.slug, m.type, m.ordre,
                (SELECT COUNT(*) FROM module_membres mm WHERE mm.module_id = m.id AND mm.statut = 'accepte') AS nb_membres
         FROM modules m
         WHERE m.type <> 'administration'
         ORDER BY m.ordre, m.nom"
    )->fetchAll();

    foreach ($modules as &$module) {
        $module['responsables'] = modules_responsables((int) $module['id']);
        $module['briques'] = array_map(fn($f) => $f['nom'], briques_du_module($module));
    }
    unset($module);

    return $modules;
}

/**
 * Un module gérable par son id, ou null (inexistant, ou Administration).
 */
function modules_trouver(int $module_id): ?array
{
    $req = base()->prepare("SELECT id, nom, slug, type, ordre FROM modules WHERE id = ? AND type <> 'administration'");
    $req->execute([$module_id]);
    return $req->fetch() ?: null;
}

/**
 * Fabrique l'adresse d'un module à partir de son nom :
 * « Éducation chrétienne » → « education-chretienne ».
 * Elle est fixée à la création et ne change plus, même si le module
 * est renommé : sinon les liens enregistrés et les favoris casseraient.
 */
function modules_fabriquer_slug(string $nom): string
{
    $slug = fabriquer_slug($nom, 40, 'module');

    // Déjà pris (ou réservé) ? On ajoute -2, -3…
    $base_slug = $slug;
    $numero = 2;
    $req = base()->prepare('SELECT 1 FROM modules WHERE slug = ?');
    while (true) {
        $req->execute([$slug]);
        if ($req->fetchColumn() === false) {
            return $slug;
        }
        $slug = $base_slug . '-' . $numero++;
    }
}

/**
 * Vérifie un nom de module. Renvoie le message d'erreur, ou null.
 */
function modules_erreur_nom(string $nom, ?int $sauf_module_id = null): ?string
{
    if ($nom === '') {
        return 'Le nom est obligatoire.';
    }
    if (mb_strlen($nom) > 100) {
        return 'Le nom est trop long (100 caractères maximum).';
    }
    $req = base()->prepare('SELECT 1 FROM modules WHERE nom = ? AND id <> ?');
    $req->execute([$nom, $sauf_module_id ?? 0]);
    if ($req->fetchColumn() !== false) {
        return 'Un module porte déjà ce nom.';
    }
    return null;
}

/**
 * Crée un module, placé à la fin du menu (avant Administration).
 * Renvoie son id.
 */
function modules_creer(string $nom, string $type): int
{
    if (!isset(MODULES_TYPES[$type])) {
        throw new InvalidArgumentException("Type de module inconnu : $type");
    }

    // 98 au plus : Administration reste toujours en dernier (99)
    $ordre = min(98, (int) base()->query("SELECT COALESCE(MAX(ordre), 0) + 1 FROM modules WHERE type <> 'administration'")->fetchColumn());

    base()->prepare('INSERT INTO modules (nom, slug, type, ordre) VALUES (?, ?, ?, ?)')
          ->execute([$nom, modules_fabriquer_slug($nom), $type, $ordre]);
    $module_id = (int) base()->lastInsertId();

    // Les briques « toujours » (ex. Fichiers) sont cochées dès la création
    modules_enregistrer_briques($module_id, []);
    return $module_id;
}

/**
 * Renomme un module. Son adresse (/m/…) ne change pas.
 */
function modules_renommer(int $module_id, string $nom): void
{
    base()->prepare("UPDATE modules SET nom = ? WHERE id = ? AND type <> 'administration'")->execute([$nom, $module_id]);
}

/**
 * Monte ou descend un module d'un cran dans le menu (flèches ▲▼).
 * Les positions sont renumérotées 1, 2, 3… ; Administration reste à part, en dernier.
 */
function modules_deplacer(int $module_id, string $sens): void
{
    $ids = base()->query("SELECT id FROM modules WHERE type <> 'administration' ORDER BY ordre, nom")->fetchAll(PDO::FETCH_COLUMN);
    $req = base()->prepare('UPDATE modules SET ordre = ? WHERE id = ?');
    foreach (nouvel_ordre($ids, $module_id, $sens) as $position => $id) {
        $req->execute([$position + 1, $id]);
    }
}

/**
 * Les briques qu'un admin peut cocher dans un module de ce type :
 * celles qui existent dans le code, moins celles réservées à un autre type.
 */
function modules_briques_cochables(array $module): array
{
    // Une brique commune (ex. le Calendrier) sert à tout le monde : elle ne se coche pas
    return array_filter(briques_existantes(), fn($fiche) => empty($fiche['commune']) && brique_permise_dans($fiche, $module));
}

/**
 * Les briques cochées d'un module : [code => ordre].
 */
function modules_briques_cochees(int $module_id): array
{
    $req = base()->prepare('SELECT brique, ordre FROM module_briques WHERE module_id = ?');
    $req->execute([$module_id]);
    return array_map('intval', array_column($req->fetchAll(), 'ordre', 'brique'));
}

/**
 * Remplace les briques cochées d'un module.
 * $choix : [code => ordre] pour chaque brique cochée.
 * Seules les briques permises pour ce module sont gardées, quoi qu'envoie le formulaire.
 */
function modules_enregistrer_briques(int $module_id, array $choix): void
{
    $module = modules_trouver($module_id);
    if ($module === null) {
        throw new InvalidArgumentException('Module introuvable');
    }
    $permises = modules_briques_cochables($module);

    $base = base();
    $base->beginTransaction();
    try {
        $base->prepare('DELETE FROM module_briques WHERE module_id = ?')->execute([$module_id]);
        $ajout = $base->prepare('INSERT INTO module_briques (module_id, brique, ordre) VALUES (?, ?, ?)');
        foreach ($choix as $code => $ordre) {
            if (isset($permises[$code])) {
                $ajout->execute([$module_id, $code, max(0, min((int) $ordre, 99))]);
            }
        }
        // Une brique « toujours » ne peut pas être décochée : rajoutée en dernier si elle manque
        foreach ($permises as $code => $fiche) {
            if (!empty($fiche['toujours']) && !isset($choix[$code])) {
                $ajout->execute([$module_id, $code, 99]);
            }
        }
        $base->commit();
    } catch (Throwable $erreur) {
        $base->rollBack();
        throw $erreur;
    }
}

/**
 * Les responsables d'un module (prénom, nom, id).
 */
function modules_responsables(int $module_id): array
{
    $req = base()->prepare(
        "SELECT mb.id, mb.prenom, mb.nom
         FROM module_membres mm JOIN membres mb ON mb.id = mm.membre_id
         WHERE mm.module_id = ? AND mm.role = 'responsable' AND mm.statut = 'accepte'
         ORDER BY mb.nom, mb.prenom"
    );
    $req->execute([$module_id]);
    return $req->fetchAll();
}

/**
 * Ceux qu'on peut nommer responsable : les membres du module qui ne le
 * sont pas encore (demande de Shirel : on choisit parmi les membres du module).
 */
function modules_responsables_possibles(int $module_id): array
{
    $req = base()->prepare(
        "SELECT mb.id, mb.prenom, mb.nom
         FROM module_membres mm JOIN membres mb ON mb.id = mm.membre_id
         WHERE mm.module_id = ? AND mm.statut = 'accepte' AND mm.role <> 'responsable' AND mb.statut = 'actif'
         ORDER BY mb.prenom, mb.nom"
    );
    $req->execute([$module_id]);
    return $req->fetchAll();
}

/**
 * Nomme un responsable. S'il ne faisait pas encore partie du module,
 * il y entre directement (sa demande en cours, s'il en avait une, est acceptée).
 * Les groupes n'ont pas de responsable (décision du plan).
 */
function modules_nommer_responsable(int $module_id, int $membre_id, int $admin_id): true|string
{
    $module = modules_trouver($module_id);
    if ($module === null) {
        return 'Module introuvable.';
    }
    if ($module['type'] !== 'service') {
        return 'Un groupe n\'a pas de responsable : ce sont les admins qui s\'en occupent.';
    }
    $req = base()->prepare("SELECT 1 FROM membres WHERE id = ? AND statut = 'actif'");
    $req->execute([$membre_id]);
    if ($req->fetchColumn() === false) {
        return 'Compte introuvable ou pas encore validé.';
    }

    base()->prepare(
        "INSERT INTO module_membres (module_id, membre_id, role, statut, decide_le, decide_par)
         VALUES (?, ?, 'responsable', 'accepte', NOW(), ?)
         ON DUPLICATE KEY UPDATE role = 'responsable', statut = 'accepte', decide_le = NOW(), decide_par = VALUES(decide_par)"
    )->execute([$module_id, $membre_id, $admin_id]);
    return true;
}

/**
 * Retire le rôle de responsable : la personne reste membre du module.
 */
function modules_retirer_responsable(int $module_id, int $membre_id): true|string
{
    $req = base()->prepare(
        "UPDATE module_membres SET role = 'membre' WHERE module_id = ? AND membre_id = ? AND role = 'responsable'"
    );
    $req->execute([$module_id, $membre_id]);
    return $req->rowCount() === 1 ? true : 'Cette personne n\'est pas responsable de ce module.';
}
