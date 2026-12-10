<?php
declare(strict_types=1);

// ============================================================
// Les membres et leurs modules : toutes les requêtes sur les comptes
// et les appartenances, au même endroit.
//
// Les pages (inscription, Mon compte...) et bientôt l'Administration
// (étape 4) appellent ces fonctions au lieu d'écrire leur SQL : une
// règle comme « une demande refusée peut être refaite » n'existe ainsi
// qu'à un seul endroit (leçon n°7).
//
// (La connexion et « rester connecté » ont leur propre fichier : connexion.php.)
// ============================================================

// ------------------------------------------------------------
// Comptes
// ------------------------------------------------------------

/**
 * Crée un compte « en attente » et une demande pour chaque module coché.
 * Renvoie l'id du nouveau membre.
 */
function creer_membre(string $prenom, string $nom, string $email, string $telephone, string $mot_de_passe, array $modules_ids): int
{
    $base = base();
    // Transaction : le compte et ses demandes sont créés ensemble, ou pas du tout
    $base->beginTransaction();
    try {
        $base->prepare(
            "INSERT INTO membres (prenom, nom, email, telephone, mot_de_passe, statut)
             VALUES (?, ?, ?, ?, ?, 'en_attente')"
        )->execute([$prenom, $nom, $email, $telephone, password_hash($mot_de_passe, PASSWORD_DEFAULT)]);
        $membre_id = (int) $base->lastInsertId();

        $demande = $base->prepare(
            "INSERT INTO module_membres (module_id, membre_id, statut) VALUES (?, ?, 'demande')"
        );
        foreach ($modules_ids as $module_id) {
            $demande->execute([$module_id, $membre_id]);
        }

        $base->commit();
    } catch (Throwable $erreur) {
        $base->rollBack();
        throw $erreur;
    }

    return $membre_id;
}

function modifier_infos_membre(int $membre_id, string $prenom, string $nom, string $telephone): void
{
    base()->prepare('UPDATE membres SET prenom = ?, nom = ?, telephone = ? WHERE id = ?')
          ->execute([$prenom, $nom, $telephone, $membre_id]);
}

function modifier_email_membre(int $membre_id, string $email): void
{
    base()->prepare('UPDATE membres SET email = ? WHERE id = ?')->execute([$email, $membre_id]);
}

function modifier_mot_de_passe_membre(int $membre_id, string $mot_de_passe): void
{
    base()->prepare('UPDATE membres SET mot_de_passe = ? WHERE id = ?')
          ->execute([password_hash($mot_de_passe, PASSWORD_DEFAULT), $membre_id]);
}

/**
 * Supprime un compte. Avant d'effacer le membre, on le fait sortir de
 * chaque module auquel il appartient : ainsi l'événement
 * « membre_quitte_module » est annoncé et chaque brique (Planning, Fichiers,
 * Enfants…) peut nettoyer ses données. Les appartenances, demandes et
 * sessions partent ensuite avec le compte (ON DELETE CASCADE).
 *
 * Quand quelqu'un quitte l'église, ses données partent aussi (décision du plan).
 */
function supprimer_membre(int $membre_id): void
{
    // Modules dont la personne fait partie (appartenances acceptées).
    // sortir_du_module() gère sa propre transaction et annonce l'événement
    // « membre_quitte_module » pour que chaque brique nettoie ses données.
    $req = base()->prepare(
        "SELECT module_id FROM module_membres
         WHERE membre_id = ? AND statut = 'accepte'"
    );
    $req->execute([$membre_id]);
    foreach ($req->fetchAll(PDO::FETCH_COLUMN) as $module_id) {
        sortir_du_module((int) $module_id, $membre_id);
    }

    // Puis le compte lui-même : appartenances, demandes et sessions partent
    // avec (ON DELETE CASCADE sur les clés étrangères de module_membres,
    // sessions_persistantes, tentatives_connexion, jetons_mot_de_passe).
    base()->prepare('DELETE FROM membres WHERE id = ?')->execute([$membre_id]);

    // Notifie SetlyMusic si le membre était lié via le SSO (shadow account).
    // L'échec de cette notification ne bloque pas la suppression Ekklesia.
    sso_setlymusic_notifier_suppression($membre_id);
}

function email_deja_utilise(string $email, ?int $sauf_membre_id = null): bool
{
    $req = base()->prepare('SELECT 1 FROM membres WHERE email = ? AND id <> ?');
    $req->execute([$email, $sauf_membre_id ?? 0]);
    return $req->fetchColumn() !== false;
}

/**
 * Nombre d'admins actifs. Sert à empêcher le dernier admin de partir :
 * sinon plus personne ne pourrait valider les comptes ni gérer Ekklesia.
 */
function nombre_admins(): int
{
    return (int) base()->query("SELECT COUNT(*) FROM membres WHERE est_admin = 1 AND statut = 'actif'")->fetchColumn();
}

// ------------------------------------------------------------
// Modules et appartenances
// ------------------------------------------------------------

/**
 * Les modules qu'on peut demander à rejoindre à l'inscription (pas Administration).
 */
function modules_proposes(): array
{
    return base()->query(
        "SELECT id, nom, type FROM modules WHERE type IN ('service', 'groupe') ORDER BY ordre, nom"
    )->fetchAll();
}

/**
 * Les modules dont la personne fait partie (demande acceptée), dans l'ordre
 * du menu, plus Administration si elle est admin ou responsable.
 */
function mes_modules(array $membre): array
{
    $req = base()->prepare(
        "SELECT m.id, m.nom, m.slug, m.type, m.ordre, mm.role
         FROM modules m
         JOIN module_membres mm ON mm.module_id = m.id
         WHERE mm.membre_id = ? AND mm.statut = 'accepte'
         ORDER BY m.ordre, m.nom"
    );
    $req->execute([$membre['id']]);
    $modules = $req->fetchAll();

    // Administration : personne n'y est inscrit, on calcule (droits.php)
    $administration = base()->query("SELECT id, nom, slug, type, ordre FROM modules WHERE type = 'administration' LIMIT 1")->fetch();
    if ($administration && role_dans_module($membre, $administration) !== null) {
        $modules[] = $administration;
    }

    return $modules;
}

/**
 * Toutes les lignes d'appartenance d'un membre : modules acceptés,
 * demandes en attente et demandes refusées.
 */
function appartenances_membre(int $membre_id): array
{
    $req = base()->prepare(
        "SELECT m.id AS module_id, m.nom, m.slug, m.type, mm.role, mm.statut, mm.demande_le
         FROM module_membres mm
         JOIN modules m ON m.id = mm.module_id
         WHERE mm.membre_id = ?
         ORDER BY m.ordre, m.nom"
    );
    $req->execute([$membre_id]);
    return $req->fetchAll();
}

/**
 * Les modules qu'un membre peut rejoindre : services et groupes dont il ne
 * fait pas encore partie, ou dont la demande a été refusée (on peut redemander).
 */
function modules_rejoignables(int $membre_id): array
{
    $req = base()->prepare(
        "SELECT m.id, m.nom, m.type
         FROM modules m
         LEFT JOIN module_membres mm ON mm.module_id = m.id AND mm.membre_id = ?
         WHERE m.type IN ('service', 'groupe')
           AND (mm.statut IS NULL OR mm.statut = 'refuse')
         ORDER BY m.ordre, m.nom"
    );
    $req->execute([$membre_id]);
    return $req->fetchAll();
}

// ------------------------------------------------------------
// Demandes pour rejoindre un service
// Partagées par Administration (étape 4) et la brique Membres (étape 5) :
// un responsable doit pouvoir décider depuis les deux endroits, avec
// les mêmes règles.
// ------------------------------------------------------------

/**
 * Les ids des services dont la personne est responsable.
 */
function services_geres_par(array $membre): array
{
    $req = base()->prepare(
        "SELECT mm.module_id FROM module_membres mm JOIN modules m ON m.id = mm.module_id
         WHERE mm.membre_id = ? AND mm.role = 'responsable' AND mm.statut = 'accepte' AND m.type = 'service'"
    );
    $req->execute([$membre['id']]);
    return array_map('intval', $req->fetchAll(PDO::FETCH_COLUMN));
}

/**
 * La personne peut-elle accepter ou refuser les demandes de ce module ?
 * Un admin peut tout ; un responsable, seulement pour ses services.
 */
function peut_decider_demande(array $membre, int $module_id): bool
{
    return est_admin($membre) || in_array($module_id, services_geres_par($membre), true);
}

/**
 * Ce qui attend une décision, regroupé par personne.
 *
 * Un admin voit : tous les comptes en attente de validation, et toutes les
 * demandes de services en cours. Un responsable voit seulement les demandes
 * pour SES services (décision du plan : il ne voit jamais ce qui concerne
 * les autres services), y compris de comptes pas encore validés ; il ne
 * pourra décider qu'après la validation du compte par un admin.
 *
 * Renvoie une liste de personnes : id, prenom, nom, email, telephone, statut,
 * cree_le, et 'demandes' (module_id, nom, type, demande_le).
 */
function demandes_a_traiter(array $membre): array
{
    $admin = est_admin($membre);
    $services = $admin ? [] : services_geres_par($membre);
    if (!$admin && $services === []) {
        return [];
    }

    // Toutes les demandes en cours (services ET groupes d'un compte en attente)
    $sql = "SELECT mb.id, mb.prenom, mb.nom, mb.email, mb.telephone, mb.statut, mb.cree_le,
                   m.id AS module_id, m.nom AS module_nom, m.type AS module_type, mm.demande_le
            FROM membres mb
            LEFT JOIN module_membres mm ON mm.membre_id = mb.id AND mm.statut = 'demande'
            LEFT JOIN modules m ON m.id = mm.module_id
            WHERE ";
    $parametres = [];
    if ($admin) {
        $sql .= "mb.statut = 'en_attente' OR mm.module_id IS NOT NULL";
    } else {
        $sql .= "m.type = 'service' AND m.id IN ("
              . implode(',', array_fill(0, count($services), '?')) . ')';
        $parametres = $services;
    }
    $sql .= ' ORDER BY mb.cree_le, mb.id, m.ordre, m.nom';

    $req = base()->prepare($sql);
    $req->execute($parametres);

    $personnes = [];
    foreach ($req->fetchAll() as $ligne) {
        $id = (int) $ligne['id'];
        $personnes[$id] ??= [
            'id' => $id, 'prenom' => $ligne['prenom'], 'nom' => $ligne['nom'], 'email' => $ligne['email'],
            'telephone' => $ligne['telephone'], 'statut' => $ligne['statut'], 'cree_le' => $ligne['cree_le'],
            'demandes' => [],
        ];
        if ($ligne['module_id'] !== null) {
            $personnes[$id]['demandes'][] = [
                'module_id'  => (int) $ligne['module_id'],
                'nom'        => $ligne['module_nom'],
                'type'       => $ligne['module_type'],
                'demande_le' => $ligne['demande_le'],
            ];
        }
    }

    // Un compte validé dont il ne reste que des groupes n'attend plus rien
    // (les groupes ne demandent pas d'accord) : il n'a rien à faire ici
    return array_values(array_filter($personnes, fn($p) => $p['statut'] === 'en_attente'
        || array_filter($p['demandes'], fn($d) => $d['type'] === 'service') !== []));
}

/**
 * Nombre de demandes en attente pour ce membre.
 * Admin : toutes les demandes de tous les services + inscriptions en attente.
 * Responsable : seulement les demandes pour ses services.
 *
 * @return int Nombre de demandes à traiter.
 */
function demandes_en_attente_count(array $membre): int
{
    $admin = est_admin($membre);
    $services = $admin ? [] : services_geres_par($membre);
    if (!$admin && $services === []) {
        return 0;
    }

    $sql = "SELECT COUNT(*) AS nb
            FROM module_membres mm
            JOIN modules m ON m.id = mm.module_id
            WHERE mm.statut = 'demande'";
    $parametres = [];

    if (!$admin) {
        $sql .= " AND m.id IN (" . implode(',', array_fill(0, count($services), '?')) . ')';
        $parametres = $services;
    }

    $req = base()->prepare($sql);
    $req->execute($parametres);
    return (int) $req->fetchColumn();
}

/**
 * Nombre de demandes en attente pour un module donné.
 * Utilisé pour afficher un badge à côté du module dans le menu.
 */
function demandes_du_module_count(int $module_id): int
{
    $req = base()->prepare(
        "SELECT COUNT(*) FROM module_membres
         WHERE module_id = ? AND statut = 'demande'"
    );
    $req->execute([$module_id]);
    return (int) $req->fetchColumn();
}

/**
 * Accepte ou refuse une demande pour rejoindre un module.
 * Les droits sont vérifiés ici aussi : une page qui oublierait de le faire
 * ne doit pas permettre à un responsable de décider pour un autre service.
 */
function decider_demande(array $decideur, int $module_id, int $membre_id, bool $accepter): true|string
{
    if (!peut_decider_demande($decideur, $module_id)) {
        return 'Tu ne peux pas décider des demandes de ce module.';
    }
    // Un responsable attend que l'admin ait vérifié que la personne est de l'église
    if (!est_admin($decideur)) {
        $req = base()->prepare("SELECT statut FROM membres WHERE id = ?");
        $req->execute([$membre_id]);
        if ($req->fetchColumn() !== 'actif') {
            return 'Ce compte doit d\'abord être validé par un admin.';
        }
    }

    $req = base()->prepare(
        "UPDATE module_membres SET statut = ?, decide_le = NOW(), decide_par = ?
         WHERE module_id = ? AND membre_id = ? AND statut = 'demande'"
    );
    $req->execute([$accepter ? 'accepte' : 'refuse', $decideur['id'], $module_id, $membre_id]);
    return $req->rowCount() === 1 ? true : 'Cette demande a déjà été traitée.';
}

/**
 * Rejoindre un module : un groupe est accepté tout de suite,
 * un service crée une demande pour le responsable.
 * $module doit venir de modules_rejoignables() : c'est ce qui garantit
 * qu'on ne peut pas rejoindre Administration ni un module déjà rejoint.
 */
function rejoindre_module(int $membre_id, array $module): void
{
    $groupe = $module['type'] === 'groupe';

    // Une ligne existe déjà si une ancienne demande a été refusée : on la réutilise
    base()->prepare(
        "INSERT INTO module_membres (module_id, membre_id, role, statut, demande_le, decide_le, decide_par)
         VALUES (?, ?, 'membre', ?, NOW(), ?, NULL)
         ON DUPLICATE KEY UPDATE role = 'membre', statut = VALUES(statut), demande_le = NOW(),
                                 decide_le = VALUES(decide_le), decide_par = NULL"
    )->execute([$module['id'], $membre_id, $groupe ? 'accepte' : 'demande', $groupe ? date('Y-m-d H:i:s') : null]);

    // Envoyer un email aux responsables du module lorsqu'une demande est créée (pour les services)
    if (!$groupe) {
        $responsables = responsabilites_module($module['id']);
        foreach ($responsables as $responsable) {
            envoyer_email_demande_module($responsable['email'], $responsable['prenom'] . ' ' . $responsable['nom'], $module, $membre_id);
        }
    }
}

// ------------------------------------------------------------
// Gérer les membres d'un module
// Partagé par la brique Membres et par Mon compte › Mes modules.
// ------------------------------------------------------------

/**
 * La personne peut-elle gérer les membres de ce module (retirer quelqu'un,
 * donner des rôles) ? Service : ses responsables et les admins.
 * Groupe : les admins seulement, car un groupe n'a pas de responsable (décision du plan).
 */
function peut_gerer_membres(array $membre, array $module): bool
{
    if (est_admin($membre)) {
        return true;
    }
    return $module['type'] === 'service' && role_dans_module($membre, $module) === 'responsable';
}

/**
 * Qui peut nommer ou retirer un chef d'équipe ? Les admins, et les
 * responsables du service (pas d'un groupe : un groupe n'a pas de responsable).
 */
function peut_nommer_responsable(array $membre, array $module): bool
{
    if (est_admin($membre)) {
        return true;
    }
    return $module['type'] === 'service' && role_dans_module($membre, $module) === 'responsable';
}

/**
 * Nomme un membre du module chef d'équipe (co-responsable). Il doit déjà
 * faire partie du module et avoir un compte actif.
 */
function nommer_responsable_module(array $membre, array $module, int $cible_id): true|string
{
    if (!peut_nommer_responsable($membre, $module)) {
        return 'Tu ne peux pas nommer un chef d\'équipe dans ce module.';
    }

    $req = base()->prepare(
        "SELECT mm.role, mb.statut
         FROM module_membres mm JOIN membres mb ON mb.id = mm.membre_id
         WHERE mm.module_id = ? AND mm.membre_id = ? AND mm.statut = 'accepte'"
    );
    $req->execute([$module['id'], $cible_id]);
    $ligne = $req->fetch();
    if (!$ligne || $ligne['statut'] !== 'actif') {
        return 'Cette personne ne fait pas partie du module (ou son compte n\'est pas actif).';
    }
    if ($ligne['role'] === 'responsable') {
        return 'Cette personne est déjà chef d\'équipe.';
    }

    base()->prepare("UPDATE module_membres SET role = 'responsable', decide_le = NOW(), decide_par = ? WHERE module_id = ? AND membre_id = ?")
          ->execute([(int) $membre['id'], $module['id'], $cible_id]);
    return true;
}

/**
 * Retire le rôle de chef d'équipe. On refuse de retirer le dernier :
 * un service ne doit pas se retrouver sans responsable.
 */
function retirer_responsable_module(array $membre, array $module, int $cible_id): true|string
{
    if (!peut_nommer_responsable($membre, $module)) {
        return 'Tu ne peux pas retirer un chef d\'équipe dans ce module.';
    }

    $req = base()->prepare(
        "SELECT role FROM module_membres WHERE module_id = ? AND membre_id = ? AND statut = 'accepte'"
    );
    $req->execute([$module['id'], $cible_id]);
    $role = $req->fetchColumn();
    if ($role === false || $role !== 'responsable') {
        return 'Cette personne n\'est pas chef d\'équipe.';
    }

    $req = base()->prepare(
        "SELECT COUNT(*) FROM module_membres WHERE module_id = ? AND role = 'responsable' AND statut = 'accepte'"
    );
    $req->execute([$module['id']]);
    if ((int) $req->fetchColumn() <= 1) {
        return 'Il doit rester au moins un chef d\'équipe : nomme d\'abord quelqu\'un d\'autre.';
    }

    base()->prepare("UPDATE module_membres SET role = 'membre', decide_le = NOW(), decide_par = ? WHERE module_id = ? AND membre_id = ?")
          ->execute([(int) $membre['id'], $module['id'], $cible_id]);
    return true;
}

/**
 * Les demandes en cours pour UN module, de la plus ancienne à la plus récente,
 * avec le statut du compte (on ne décide qu'après la validation par un admin,
 * sauf si on est admin).
 */
function demandes_du_module(int $module_id): array
{
    $req = base()->prepare(
        "SELECT mb.id, mb.prenom, mb.nom, mb.statut AS statut_compte, mm.demande_le
         FROM module_membres mm JOIN membres mb ON mb.id = mm.membre_id
         WHERE mm.module_id = ? AND mm.statut = 'demande'
         ORDER BY mm.demande_le, mb.nom"
    );
    $req->execute([$module_id]);
    return $req->fetchAll();
}

/**
 * Fait sortir une personne d'un module (retirée ou partie d'elle-même).
 * La ligne est effacée : la personne pourra refaire une demande plus tard,
 * comme après un refus (décision du plan). Les briques sont prévenues pour
 * effacer ce qui la concerne dans ce module (rôles, services à venir...).
 */
function sortir_du_module(int $module_id, int $membre_id): void
{
    $base = base();
    // Transaction : l'appartenance et les données des briques partent ensemble
    $base->beginTransaction();
    try {
        $base->prepare("DELETE FROM module_membres WHERE module_id = ? AND membre_id = ? AND statut = 'accepte'")
             ->execute([$module_id, $membre_id]);
        annoncer('membre_quitte_module', $module_id, $membre_id);
        $base->commit();
    } catch (Throwable $erreur) {
        $base->rollBack();
        throw $erreur;
    }
}

/**
 * Un responsable (ou un admin) retire quelqu'un du module.
 * On ne retire pas un responsable ici : un admin doit d'abord lui retirer
 * ce rôle (Administration › Modules), pour qu'un service ne se retrouve
 * pas sans responsable par un clic de trop.
 */
function retirer_du_module(array $decideur, array $module, int $membre_id): true|string
{
    if (!peut_gerer_membres($decideur, $module)) {
        return 'Tu ne peux pas gérer les membres de ce module.';
    }
    $req = base()->prepare("SELECT role FROM module_membres WHERE module_id = ? AND membre_id = ? AND statut = 'accepte'");
    $req->execute([$module['id'], $membre_id]);
    $role = $req->fetchColumn();
    if ($role === false) {
        return 'Cette personne ne fait pas partie du module.';
    }
    if ($role === 'responsable') {
        return 'C\'est un responsable : un admin doit d\'abord lui retirer ce rôle.';
    }

    sortir_du_module((int) $module['id'], $membre_id);
    return true;
}

/**
 * Quitter un module soi-même (Mon compte › Mes modules).
 * Un responsable ne peut pas partir tant qu'il l'est : un admin doit
 * d'abord lui retirer ce rôle (décision validée par Shirel).
 */
function quitter_module(int $membre_id, int $module_id): true|string
{
    $req = base()->prepare(
        "SELECT mm.role, m.type FROM module_membres mm JOIN modules m ON m.id = mm.module_id
         WHERE mm.module_id = ? AND mm.membre_id = ? AND mm.statut = 'accepte'"
    );
    $req->execute([$module_id, $membre_id]);
    $ligne = $req->fetch();
    if (!$ligne || $ligne['type'] === 'administration') {
        return 'Tu ne fais pas partie de ce module.';
    }
    if ($ligne['role'] === 'responsable') {
        return 'Tu es responsable de ce service : demande d\'abord à un admin de te retirer ce rôle.';
    }

    sortir_du_module($module_id, $membre_id);
    return true;
}

/**
 * Prévient la personne que son compte est validé (email « Ton compte est validé »).
 * Renvoie true, ou le message d'erreur d'envoi (la validation, elle, est faite).
 */
function envoyer_email_compte_valide(int $membre_id): true|string
{
    $req = base()->prepare("SELECT prenom, email FROM membres WHERE id = ? AND statut = 'actif'");
    $req->execute([$membre_id]);
    $membre = $req->fetch();
    if (!$membre) {
        return 'Compte introuvable.';
    }
    return envoyer_email($membre['email'], 'Ton compte ' . APP_NOM . ' est validé', 'compte-valide', [
        'prenom' => $membre['prenom'],
        'lien'   => adresse_du_site() . '/connexion',
    ]);
}
