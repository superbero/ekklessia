<?php
declare(strict_types=1);

// ============================================================
// Logique de la brique Planning.
// Les cultes sont communs à tous les services ; les postes, les
// compétences et les affectations appartiennent à un module, et chaque
// fonction qui y touche reçoit l'id du module en premier (règle des briques).
//
// Rôle et poste, c'est la même chose (décision de Shirel) : ce que
// chacun sait faire, ce sont les postes qu'il peut tenir (« compétences »,
// cochées dans l'onglet Équipe, comme dans Setly).
// ============================================================

const PLANNING_LONGUEUR_POSTE = 60;

// ------------------------------------------------------------
// Cultes
// ------------------------------------------------------------

// Les sortes de cultes et leur nom à l'écran
const PLANNING_TYPES = [
    'dimanche'       => 'Culte',
    'special'        => 'Culte spécial',
    'soiree_louange' => 'Soirée louange',
];

/**
 * L'heure à partir de laquelle un culte du jour passe dans l'historique
 * (20 h : le planning du dimanche reste affiché toute la journée, même
 * si le culte finit à 12 h 30). Format HH:MM:SS, vérifié parce qu'il est
 * glissé dans les requêtes SQL.
 */
function planning_heure_historique(): string
{
    $heure = reglage('culte_dimanche')['historique'] ?? '20:00';
    return preg_match('/^\d{2}:\d{2}$/', $heure) ? $heure . ':00' : '20:00:00';
}

/**
 * Le moment où un culte passe dans l'historique : à 20 h, ou à sa vraie
 * fin si elle est plus tard (une soirée louange qui finit à 22 h).
 */
function planning_fin_culte(array $culte): DateTimeImmutable
{
    $heure = max(substr($culte['heure_fin'], 0, 8), planning_heure_historique());
    return new DateTimeImmutable($culte['date_culte'] . ' ' . $heure);
}

/**
 * Le même calcul en SQL, pour les requêtes : « le culte n'est pas encore
 * passé » s'écrit planning_sql_fin('c') . ' > ?'.
 */
function planning_sql_fin(string $alias = ''): string
{
    $prefixe = $alias !== '' ? $alias . '.' : '';
    return "TIMESTAMP({$prefixe}date_culte, GREATEST({$prefixe}heure_fin, '" . planning_heure_historique() . "'))";
}

/**
 * Crée les cultes du dimanche qui manquent : le dimanche qui arrive et les
 * 4 suivants (réglage 'a_l_avance'), pour préparer un mois à l'avance
 * (demande de Shirel).
 *
 * « Le dimanche qui arrive » : aujourd'hui si on est dimanche avant l'heure
 * de fin, sinon le dimanche suivant. Passé dimanche 20 h, la série avance
 * d'une semaine.
 *
 * Pas de tâche planifiée sur l'hébergement : la fonction est appelée au
 * début des pages du Planning et du Tableau de bord, et ne crée que ce qui
 * manque. Les heures viennent de config/app.php.
 */
function planning_assurer_cultes_du_dimanche(): void
{
    $reglage = reglage('culte_dimanche');
    if (!is_array($reglage)) {
        return; // pas de culte automatique configuré
    }

    // Le dimanche du jour compte encore jusqu'à son passage dans l'historique (20 h)
    $maintenant = new DateTimeImmutable();
    $premier = $maintenant->format('w') === '0' && $maintenant->format('H:i:s') < planning_heure_historique()
        ? $maintenant
        : $maintenant->modify('next sunday');

    // Déjà là : créé automatiquement, ou à la main à la même heure
    $existe = base()->prepare('SELECT 1 FROM cultes WHERE date_culte = ? AND (automatique = 1 OR heure_debut = ?)');
    $ajout = base()->prepare(
        "INSERT INTO cultes (date_culte, heure_debut, heure_fin, titre, type, automatique) VALUES (?, ?, ?, ?, 'dimanche', 1)"
    );
    for ($semaine = 0; $semaine <= (int) ($reglage['a_l_avance'] ?? 0); $semaine++) {
        $date = $premier->modify("+$semaine week")->format('Y-m-d');
        $existe->execute([$date, $reglage['debut']]);
        if ($existe->fetchColumn() === false) {
            $ajout->execute([$date, $reglage['debut'], $reglage['fin'], $reglage['titre'] ?? null]);
        }
    }
}

/**
 * Les prochains cultes (pas encore terminés), du plus proche au plus lointain.
 */
function planning_cultes_a_venir(int $limite = 8): array
{
    $req = base()->prepare(
        'SELECT * FROM cultes
         WHERE ' . planning_sql_fin() . ' > ?
         ORDER BY date_culte, heure_debut
         LIMIT ' . max(1, $limite)
    );
    $req->execute([date('Y-m-d H:i:s')]);
    return $req->fetchAll();
}

function planning_culte(int $culte_id): ?array
{
    $req = base()->prepare('SELECT * FROM cultes WHERE id = ?');
    $req->execute([$culte_id]);
    return $req->fetch() ?: null;
}

function planning_culte_passe(array $culte): bool
{
    return planning_fin_culte($culte) <= new DateTimeImmutable();
}

/**
 * Les derniers cultes terminés, du plus récent au plus ancien. Un culte
 * passé reste modifiable par les responsables et les admins (demande de
 * Shirel : corriger après coup, et plus tard l'appel ou les chants joués).
 */
function planning_cultes_passes(int $limite = 8): array
{
    $req = base()->prepare(
        'SELECT * FROM cultes
         WHERE ' . planning_sql_fin() . ' <= ?
         ORDER BY date_culte DESC, heure_debut DESC
         LIMIT ' . max(1, $limite)
    );
    $req->execute([date('Y-m-d H:i:s')]);
    return $req->fetchAll();
}

/**
 * Le nom d'un culte à l'écran : « Culte du dimanche 15 novembre »,
 * « Soirée louange du vendredi 20 novembre », « Culte de Noël du … ».
 */
function planning_nom_culte(array $culte): string
{
    $nom = $culte['titre'] ?: (PLANNING_TYPES[$culte['type'] ?? 'dimanche'] ?? 'Culte');
    return $nom . ' du ' . date_longue($culte['date_culte']);
}

/**
 * Les sortes de cultes que cette personne peut ajouter à la main.
 * Culte spécial : tout responsable (la page l'a vérifié) et les admins.
 * Soirée louange : seulement les responsables de la Louange et les admins
 * (demande de Shirel). Le service Louange est désigné dans config/app.php.
 */
function planning_types_ajoutables(array $membre): array
{
    $types = ['special' => PLANNING_TYPES['special']];
    $louange = module_par_slug((string) reglage('service_louange', ''));
    if (est_admin($membre) || ($louange && role_dans_module($membre, $louange) === 'responsable')) {
        $types['soiree_louange'] = PLANNING_TYPES['soiree_louange'];
    }
    return $types;
}

/**
 * Ajoute un culte à la main (culte spécial ou soirée louange).
 * Renvoie son id, ou un tableau d'erreurs par champ.
 */
function planning_creer_culte(array $membre, string $type, string $date, string $debut, string $fin, string $titre): int|array
{
    $erreurs = [];
    if (!isset(planning_types_ajoutables($membre)[$type])) {
        $erreurs['type'] = 'Tu ne peux pas créer ce type de culte.';
    }
    $jour = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
    if ($jour === false || $jour->format('Y-m-d') !== $date) {
        $erreurs['date'] = 'Choisis une date.';
    }
    if (!preg_match('/^\d{2}:\d{2}$/', $debut) || !preg_match('/^\d{2}:\d{2}$/', $fin)) {
        $erreurs['heures'] = 'Indique l\'heure de début et de fin.';
    } elseif ($fin <= $debut) {
        $erreurs['heures'] = 'La fin doit être après le début.';
    }
    if (mb_strlen($titre) > 100) {
        $erreurs['titre'] = 'Le titre est trop long (100 caractères maximum).';
    }
    if ($erreurs === [] && $jour < new DateTimeImmutable('today')) {
        $erreurs['date'] = 'Cette date est déjà passée.';
    }
    if ($erreurs === []) {
        // Le même culte créé deux fois par deux personnes : c'est le doublon à éviter
        $req = base()->prepare('SELECT 1 FROM cultes WHERE date_culte = ? AND heure_debut = ?');
        $req->execute([$date, $debut]);
        if ($req->fetchColumn() !== false) {
            $erreurs['date'] = 'Un culte existe déjà ce jour-là à cette heure.';
        }
    }
    if ($erreurs !== []) {
        return $erreurs;
    }

    base()->prepare(
        'INSERT INTO cultes (date_culte, heure_debut, heure_fin, titre, type, cree_par) VALUES (?, ?, ?, ?, ?, ?)'
    )->execute([$date, $debut, $fin, $titre !== '' ? $titre : null, $type, $membre['id']]);
    return (int) base()->lastInsertId();
}

/**
 * Supprime un culte, avec tout ce que les services y avaient prévu.
 * Réservé aux admins (vérifié par la page) : il concerne tous les services.
 */
function planning_supprimer_culte(int $culte_id): void
{
    base()->prepare('DELETE FROM cultes WHERE id = ?')->execute([$culte_id]);
}

// ------------------------------------------------------------
// Postes du module
// ------------------------------------------------------------

/**
 * Les postes du module, dans l'ordre où ils ont été créés.
 */
function planning_postes(int $module_id): array
{
    $req = base()->prepare('SELECT id, nom FROM planning_postes WHERE module_id = ? ORDER BY ordre, id');
    $req->execute([$module_id]);
    return $req->fetchAll();
}

function planning_erreur_nom_poste(int $module_id, string $nom, ?int $sauf_poste_id = null): ?string
{
    if ($nom === '') {
        return 'Donne un nom au poste.';
    }
    if (mb_strlen($nom) > PLANNING_LONGUEUR_POSTE) {
        return 'Le nom est trop long (' . PLANNING_LONGUEUR_POSTE . ' caractères maximum).';
    }
    $req = base()->prepare('SELECT 1 FROM planning_postes WHERE module_id = ? AND nom = ? AND id <> ?');
    $req->execute([$module_id, $nom, $sauf_poste_id ?? 0]);
    return $req->fetchColumn() !== false ? 'Ce poste existe déjà dans ce module.' : null;
}

function planning_creer_poste(int $module_id, string $nom): true|string
{
    if ($erreur = planning_erreur_nom_poste($module_id, $nom)) {
        return $erreur;
    }
    // Un nouveau poste se range à la fin
    $req = base()->prepare('SELECT COALESCE(MAX(ordre), 0) + 1 FROM planning_postes WHERE module_id = ?');
    $req->execute([$module_id]);
    base()->prepare('INSERT INTO planning_postes (module_id, nom, ordre) VALUES (?, ?, ?)')
          ->execute([$module_id, $nom, (int) $req->fetchColumn()]);
    return true;
}

function planning_renommer_poste(int $module_id, int $poste_id, string $nom): true|string
{
    if ($erreur = planning_erreur_nom_poste($module_id, $nom, $poste_id)) {
        return $erreur;
    }
    base()->prepare('UPDATE planning_postes SET nom = ? WHERE id = ? AND module_id = ?')->execute([$nom, $poste_id, $module_id]);
    return true;
}

/**
 * Monte ou descend un poste d'un cran (flèches ▲▼) : c'est l'ordre des
 * blocs quand on organise un culte. Positions renumérotées 1, 2, 3…
 */
function planning_deplacer_poste(int $module_id, int $poste_id, string $sens): void
{
    $ids = array_column(planning_postes($module_id), 'id');
    $req = base()->prepare('UPDATE planning_postes SET ordre = ? WHERE id = ? AND module_id = ?');
    foreach (nouvel_ordre($ids, $poste_id, $sens) as $position => $id) {
        $req->execute([$position + 1, $id, $module_id]);
    }
}

/**
 * Supprime un poste du catalogue, avec ses compétences et ses affectations
 * (passées comprises).
 */
function planning_supprimer_poste(int $module_id, int $poste_id): true|string
{
    $req = base()->prepare('DELETE FROM planning_postes WHERE id = ? AND module_id = ?');
    $req->execute([$poste_id, $module_id]);
    return $req->rowCount() === 1 ? true : 'Ce poste n\'existe plus.';
}

/**
 * Le poste appartient-il bien à ce module ? (toute action sur un poste passe par là)
 */
function planning_poste_du_module(int $module_id, int $poste_id): ?array
{
    $req = base()->prepare('SELECT * FROM planning_postes WHERE id = ? AND module_id = ?');
    $req->execute([$poste_id, $module_id]);
    return $req->fetch() ?: null;
}

// ------------------------------------------------------------
// L'équipe : qui sait tenir quel poste (« compétences »)
// ------------------------------------------------------------

/**
 * Les membres du module (validés), par prénom.
 */
function planning_membres_du_module(int $module_id): array
{
    $req = base()->prepare(
        "SELECT mb.id, mb.prenom, mb.nom, mm.role AS role_module
         FROM module_membres mm JOIN membres mb ON mb.id = mm.membre_id
         WHERE mm.module_id = ? AND mm.statut = 'accepte' AND mb.statut = 'actif'
         ORDER BY mm.role = 'responsable' DESC, mb.prenom, mb.nom"
    );
    $req->execute([$module_id]);
    return $req->fetchAll();
}

/**
 * Les données d'équipe que Setly récupère pour son cache : membres du module
 * (avec leur rôle) et compétences. Pas de mot de passe, pas d'email des autres
 * modules : uniquement ce service.
 */
function planning_donnees_setly(int $module_id): array
{
    $req = base()->prepare(
        "SELECT mb.id AS ekklesia_id, mb.email, mb.prenom, mb.nom, mb.telephone, mm.role
         FROM module_membres mm JOIN membres mb ON mb.id = mm.membre_id
         WHERE mm.module_id = ? AND mm.statut = 'accepte' AND mb.statut = 'actif'
         ORDER BY mm.role = 'responsable' DESC, mb.nom, mb.prenom"
    );
    $req->execute([$module_id]);

    $competences = planning_competences($module_id);
    $postes = planning_postes($module_id);

    $liste = [];
    foreach ($postes as $poste) {
        $membres = [];
        foreach ($competences as $membre_id => $postes_du_membre) {
            if (in_array((int) $poste['id'], $postes_du_membre, true)) {
                $membres[] = (int) $membre_id;
            }
        }
        $liste[] = ['id' => (int) $poste['id'], 'nom' => $poste['nom'], 'membres' => $membres];
    }

    return ['membres' => $req->fetchAll(), 'competences' => $liste];
}

/**
 * Crée une compétence (un poste) et l'attribue tout de suite aux membres cochés.
 * Sert à la page Gestion d'équipe : on n'a pas besoin d'aller dans « Postes »
 * avant de pouvoir attribuer une nouvelle compétence.
 */
function planning_creer_competence(int $module_id, string $nom, array $membre_ids): true|string
{
    if ($erreur = planning_erreur_nom_poste($module_id, $nom)) {
        return $erreur;
    }

    $membres = array_map('intval', array_column(planning_membres_du_module($module_id), 'id'));

    $base = base();
    $base->beginTransaction();
    try {
        $req = $base->prepare('SELECT COALESCE(MAX(ordre), 0) + 1 FROM planning_postes WHERE module_id = ?');
        $req->execute([$module_id]);
        $base->prepare('INSERT INTO planning_postes (module_id, nom, ordre) VALUES (?, ?, ?)')
             ->execute([$module_id, $nom, (int) $req->fetchColumn()]);
        $poste_id = (int) $base->lastInsertId();

        $ajout = $base->prepare('INSERT IGNORE INTO planning_competences (poste_id, membre_id) VALUES (?, ?)');
        foreach (array_unique(array_map('intval', $membre_ids)) as $membre_id) {
            if (in_array($membre_id, $membres, true)) {
                $ajout->execute([$poste_id, $membre_id]);
            }
        }
        $base->commit();
    } catch (Throwable $erreur) {
        $base->rollBack();
        throw $erreur;
    }
    return true;
}

/**
 * Les postes que chacun sait tenir dans ce module : [membre_id => [poste_id, ...]].
 */
function planning_competences(int $module_id): array
{
    $req = base()->prepare(
        'SELECT c.membre_id, c.poste_id FROM planning_competences c
         JOIN planning_postes p ON p.id = c.poste_id
         WHERE p.module_id = ?'
    );
    $req->execute([$module_id]);

    $resultat = [];
    foreach ($req->fetchAll() as $ligne) {
        $resultat[(int) $ligne['membre_id']][] = (int) $ligne['poste_id'];
    }
    return $resultat;
}

/**
 * Enregistre l'onglet Équipe en une fois : $choix = [membre_id => [poste_id, ...]].
 * Seuls les membres et les postes de CE module sont pris en compte,
 * quoi qu'envoie le formulaire.
 */
function planning_enregistrer_equipe(int $module_id, array $choix): void
{
    $membres = array_map('intval', array_column(planning_membres_du_module($module_id), 'id'));
    $postes = array_map('intval', array_column(planning_postes($module_id), 'id'));

    $base = base();
    $base->beginTransaction();
    try {
        // On efface les compétences du module, puis on remet celles qui sont cochées
        $base->prepare(
            'DELETE c FROM planning_competences c JOIN planning_postes p ON p.id = c.poste_id WHERE p.module_id = ?'
        )->execute([$module_id]);

        $ajout = $base->prepare('INSERT INTO planning_competences (poste_id, membre_id) VALUES (?, ?)');
        foreach ($choix as $membre_id => $postes_coches) {
            if (!in_array((int) $membre_id, $membres, true) || !is_array($postes_coches)) {
                continue;
            }
            foreach (array_unique(array_map('intval', $postes_coches)) as $poste_id) {
                if (in_array($poste_id, $postes, true)) {
                    $ajout->execute([$poste_id, (int) $membre_id]);
                }
            }
        }
        $base->commit();
    } catch (Throwable $erreur) {
        $base->rollBack();
        throw $erreur;
    }
}

/**
 * Prise « etiquettes_membres » : à côté du nom de chacun dans la liste des
 * membres, les postes qu'il sait tenir. [membre_id => ['Piano', 'Chant']]
 */
function planning_etiquettes_membres(int $module_id): array
{
    $noms = array_column(planning_postes($module_id), 'nom', 'id');
    $etiquettes = [];
    foreach (planning_competences($module_id) as $membre_id => $postes) {
        foreach ($postes as $poste_id) {
            $etiquettes[$membre_id][] = $noms[$poste_id];
        }
    }
    return $etiquettes;
}

// ------------------------------------------------------------
// Le planning : qui est à quel poste
// ------------------------------------------------------------

/**
 * Le planning du module pour une liste de cultes.
 * Renvoie [culte_id => [poste_id => ['affectes' => [...], 'inutile' => bool, 'refus' => [...]]]]
 * pour chaque poste du catalogue. Un poste sans personne, ni marqué
 * « pas besoin », est un poste vide.
 */
function planning_grille(int $module_id, array $cultes_ids): array
{
    $cultes_ids = array_values(array_map('intval', $cultes_ids));
    $postes = planning_postes($module_id);
    $grille = [];
    foreach ($cultes_ids as $culte_id) {
        foreach ($postes as $poste) {
            $grille[$culte_id][(int) $poste['id']] = ['affectes' => [], 'inutile' => false, 'refus' => []];
        }
    }
    if ($cultes_ids === [] || $postes === []) {
        return $grille;
    }

    $marques = implode(',', array_fill(0, count($cultes_ids), '?'));
    $parametres = [...$cultes_ids, $module_id];

    $req = base()->prepare(
        "SELECT a.culte_id, a.poste_id, mb.id, mb.prenom, mb.nom
         FROM planning_affectations a
         JOIN planning_postes p ON p.id = a.poste_id
         JOIN membres mb ON mb.id = a.membre_id
         WHERE a.culte_id IN ($marques) AND p.module_id = ?
         ORDER BY mb.prenom, mb.nom"
    );
    $req->execute($parametres);
    foreach ($req->fetchAll() as $l) {
        $grille[(int) $l['culte_id']][(int) $l['poste_id']]['affectes'][] = ['id' => (int) $l['id'], 'prenom' => $l['prenom'], 'nom' => $l['nom']];
    }

    $req = base()->prepare(
        "SELECT i.culte_id, i.poste_id FROM planning_postes_inutiles i
         JOIN planning_postes p ON p.id = i.poste_id
         WHERE i.culte_id IN ($marques) AND p.module_id = ?"
    );
    $req->execute($parametres);
    foreach ($req->fetchAll() as $l) {
        $grille[(int) $l['culte_id']][(int) $l['poste_id']]['inutile'] = true;
    }

    $req = base()->prepare(
        "SELECT r.culte_id, r.poste_id, mb.prenom, mb.nom FROM planning_refus r
         JOIN planning_postes p ON p.id = r.poste_id
         JOIN membres mb ON mb.id = r.membre_id
         WHERE r.culte_id IN ($marques) AND p.module_id = ?"
    );
    $req->execute($parametres);
    foreach ($req->fetchAll() as $l) {
        $grille[(int) $l['culte_id']][(int) $l['poste_id']]['refus'][] = $l['prenom'] . ' ' . $l['nom'];
    }

    return $grille;
}

/**
 * Pour organiser un culte : pour chaque poste du module, les membres qu'on
 * peut cocher. Ceux qui savent tenir ce poste (onglet Équipe) d'abord
 * (décision du plan), puis tous les autres, qui restent sélectionnables.
 * Renvoie [poste_id => [membres : id, prenom, nom, sait_le_faire, indisponible]].
 */
function planning_candidats(int $module_id, array $culte, array $postes): array
{
    $membres = planning_membres_du_module($module_id);
    $competences = planning_competences($module_id);

    $req = base()->prepare('SELECT membre_id FROM indisponibilites WHERE date_jour = ?');
    $req->execute([$culte['date_culte']]);
    $indisponibles = array_flip(array_map('intval', $req->fetchAll(PDO::FETCH_COLUMN)));

    $candidats = [];
    foreach ($postes as $poste) {
        $pid = (int) $poste['id'];
        $liste = [];
        foreach ($membres as $m) {
            $mid = (int) $m['id'];
            $liste[] = $m + [
                'sait_le_faire' => in_array($pid, $competences[$mid] ?? [], true),
                'indisponible'  => isset($indisponibles[$mid]),
            ];
        }
        // Ceux qui savent tenir le poste d'abord, puis par prénom
        usort($liste, fn($a, $b) => [$b['sait_le_faire'], $a['prenom'], $a['nom']] <=> [$a['sait_le_faire'], $b['prenom'], $b['nom']]);
        $candidats[$pid] = $liste;
    }
    return $candidats;
}

/**
 * Enregistre tout le planning d'un culte pour ce module, en une fois.
 *
 * $choix     : [poste_id => [membre_id, ...]] les personnes cochées
 * $inutiles  : [poste_id, ...] les postes marqués « pas besoin ce culte »
 *
 * Tout ce qui peut l'être est enregistré. Une nouvelle personne indisponible
 * ou déjà programmée ce jour-là n'est PAS ajoutée tout de suite : elle est
 * renvoyée « en attente » pour que le responsable choisisse entre « Valider
 * quand même » et « Choisir quelqu'un d'autre » (décision du plan : avertir,
 * jamais bloquer). Les autres sont enregistrés : on ne refait jamais tout
 * à cause d'une seule personne (demande de Shirel).
 *
 * Renvoie ['ajouts' => n, 'retraits' => n, 'en_attente' => [[poste_id, membre_id, nom, poste, messages]], 'erreurs' => [...]].
 */
function planning_enregistrer_culte(int $module_id, int $culte_id, array $choix, array $inutiles, int $par): array
{
    $bilan = ['ajouts' => 0, 'retraits' => 0, 'en_attente' => [], 'erreurs' => []];
    if (planning_culte($culte_id) === null) {
        $bilan['erreurs'][] = 'Ce culte n\'existe plus : rien n\'a été enregistré.';
        return $bilan;
    }

    $inutiles = array_map('intval', $inutiles);
    $grille = planning_grille($module_id, [$culte_id])[$culte_id] ?? [];
    $noms = [];
    foreach (planning_membres_du_module($module_id) as $m) {
        $noms[(int) $m['id']] = $m['prenom'] . ' ' . $m['nom'];
    }

    foreach (planning_postes($module_id) as $poste) {
        $pid = (int) $poste['id'];
        $case = $grille[$pid];

        if (in_array($pid, $inutiles, true)) {
            if (!$case['inutile']) {
                planning_marquer_inutile($module_id, $culte_id, $pid, true);
            }
            continue;
        }
        if ($case['inutile']) {
            planning_marquer_inutile($module_id, $culte_id, $pid, false);
        }

        $actuels = array_column($case['affectes'], 'id');
        // Seules les personnes du module comptent, quoi qu'envoie le formulaire
        $voulus = array_values(array_intersect(array_map('intval', $choix[$pid] ?? []), array_keys($noms)));

        foreach (array_diff($actuels, $voulus) as $membre_id) {
            planning_desaffecter($module_id, $culte_id, $pid, (int) $membre_id);
            $bilan['retraits']++;
        }

        foreach (array_diff($voulus, $actuels) as $membre_id) {
            $alertes = planning_alertes_affectation($culte_id, $pid, (int) $membre_id);
            if ($alertes !== []) {
                $bilan['en_attente'][] = ['poste_id' => $pid, 'membre_id' => (int) $membre_id,
                    'nom' => $noms[$membre_id], 'poste' => $poste['nom'], 'messages' => $alertes];
                continue;
            }
            $resultat = planning_affecter($module_id, $culte_id, $pid, (int) $membre_id, $par);
            if ($resultat === true) {
                $bilan['ajouts']++;
            } else {
                $bilan['erreurs'][] = $noms[$membre_id] . ' : ' . $resultat;
            }
        }
    }

    return $bilan;
}

/**
 * Vérifie que le culte et le poste existent encore. Renvoie le message
 * d'erreur, ou null. Un culte passé reste modifiable par ceux qui gèrent
 * le module (demande de Shirel) : la page qui appelle a déjà vérifié leurs droits.
 */
function planning_erreur_modification(int $module_id, int $culte_id, int $poste_id): ?string
{
    if (planning_culte($culte_id) === null) {
        return 'Ce culte n\'existe plus.';
    }
    if (planning_poste_du_module($module_id, $poste_id) === null) {
        return 'Ce poste n\'existe plus.';
    }
    return null;
}

/**
 * Affecte un membre du module à un poste pour un culte.
 * Mettre quelqu'un au poste efface « X a refusé » et « pas besoin » :
 * le poste est de nouveau pourvu.
 */
function planning_affecter(int $module_id, int $culte_id, int $poste_id, int $membre_id, int $par): true|string
{
    if ($erreur = planning_erreur_modification($module_id, $culte_id, $poste_id)) {
        return $erreur;
    }
    $req = base()->prepare("SELECT 1 FROM module_membres WHERE module_id = ? AND membre_id = ? AND statut = 'accepte'");
    $req->execute([$module_id, $membre_id]);
    if ($req->fetchColumn() === false) {
        return 'Cette personne ne fait pas partie du module.';
    }

    $base = base();
    $base->beginTransaction();
    try {
        $base->prepare('INSERT IGNORE INTO planning_affectations (culte_id, poste_id, membre_id, affecte_par) VALUES (?, ?, ?, ?)')
             ->execute([$culte_id, $poste_id, $membre_id, $par]);
        $base->prepare('DELETE FROM planning_refus WHERE culte_id = ? AND poste_id = ?')->execute([$culte_id, $poste_id]);
        $base->prepare('DELETE FROM planning_postes_inutiles WHERE culte_id = ? AND poste_id = ?')->execute([$culte_id, $poste_id]);
        $base->commit();
    } catch (Throwable $erreur) {
        $base->rollBack();
        throw $erreur;
    }
    return true;
}

/**
 * Retire quelqu'un d'un poste (décision du responsable, pas un refus).
 */
function planning_desaffecter(int $module_id, int $culte_id, int $poste_id, int $membre_id): true|string
{
    if ($erreur = planning_erreur_modification($module_id, $culte_id, $poste_id)) {
        return $erreur;
    }
    base()->prepare('DELETE FROM planning_affectations WHERE culte_id = ? AND poste_id = ? AND membre_id = ?')
          ->execute([$culte_id, $poste_id, $membre_id]);
    return true;
}

/**
 * Marque un poste « pas besoin à ce culte » (ou l'annule).
 * Un poste dont on n'a pas besoin ne doit avoir personne : les
 * éventuelles affectations sont retirées.
 */
function planning_marquer_inutile(int $module_id, int $culte_id, int $poste_id, bool $inutile): true|string
{
    if ($erreur = planning_erreur_modification($module_id, $culte_id, $poste_id)) {
        return $erreur;
    }
    $base = base();
    if ($inutile) {
        $base->prepare('INSERT IGNORE INTO planning_postes_inutiles (culte_id, poste_id) VALUES (?, ?)')->execute([$culte_id, $poste_id]);
        $base->prepare('DELETE FROM planning_affectations WHERE culte_id = ? AND poste_id = ?')->execute([$culte_id, $poste_id]);
        $base->prepare('DELETE FROM planning_refus WHERE culte_id = ? AND poste_id = ?')->execute([$culte_id, $poste_id]);
    } else {
        $base->prepare('DELETE FROM planning_postes_inutiles WHERE culte_id = ? AND poste_id = ?')->execute([$culte_id, $poste_id]);
    }
    return true;
}

/**
 * Événement « membre_quitte_module » : la personne ne fait plus partie du
 * module ; ses services À VENIR dans ce module sont libérés et ses
 * compétences dans ce module effacées. Les cultes passés gardent leur historique.
 */
function planning_quand_quitte_module(int $module_id, int $membre_id): void
{
    base()->prepare(
        'DELETE a FROM planning_affectations a
         JOIN planning_postes p ON p.id = a.poste_id
         JOIN cultes c ON c.id = a.culte_id
         WHERE p.module_id = ? AND a.membre_id = ? AND ' . planning_sql_fin('c') . ' > ?'
    )->execute([$module_id, $membre_id, date('Y-m-d H:i:s')]);

    base()->prepare(
        'DELETE c FROM planning_competences c JOIN planning_postes p ON p.id = c.poste_id
         WHERE p.module_id = ? AND c.membre_id = ?'
    )->execute([$module_id, $membre_id]);
}

// ------------------------------------------------------------
// Avertissements, refus, mes services
// ------------------------------------------------------------

/**
 * Ce qui doit faire hésiter avant d'affecter quelqu'un : il est déjà
 * programmé ce jour-là (dans n'importe quel service), ou il s'est déclaré
 * indisponible. Renvoie une liste de phrases ; vide = rien à signaler.
 * Ce n'est jamais un blocage (décision du plan) : la page propose
 * « Valider quand même ».
 */
function planning_alertes_affectation(int $culte_id, int $poste_id, int $membre_id): array
{
    $culte = planning_culte($culte_id);
    if ($culte === null) {
        return [];
    }

    $req = base()->prepare('SELECT prenom, nom FROM membres WHERE id = ?');
    $req->execute([$membre_id]);
    $personne = $req->fetch();
    if (!$personne) {
        return [];
    }
    $qui = $personne['prenom'] . ' ' . $personne['nom'];
    $jour = date_longue($culte['date_culte']);
    $alertes = [];

    $req = base()->prepare(
        'SELECT m.nom AS module, p.nom AS poste
         FROM planning_affectations a
         JOIN cultes c ON c.id = a.culte_id
         JOIN planning_postes p ON p.id = a.poste_id
         JOIN modules m ON m.id = p.module_id
         WHERE a.membre_id = ? AND c.date_culte = ? AND NOT (a.culte_id = ? AND a.poste_id = ?)
         ORDER BY m.ordre, p.ordre'
    );
    $req->execute([$membre_id, $culte['date_culte'], $culte_id, $poste_id]);
    foreach ($req->fetchAll() as $ligne) {
        // « dans le service » : évite « au Accueil » (l'article dépend du nom du service)
        $alertes[] = "$qui est déjà programmé(e) dans le service {$ligne['module']} ({$ligne['poste']}) le $jour.";
    }

    $req = base()->prepare('SELECT 1 FROM indisponibilites WHERE membre_id = ? AND date_jour = ?');
    $req->execute([$membre_id, $culte['date_culte']]);
    if ($req->fetchColumn() !== false) {
        $alertes[] = "$qui s'est déclaré(e) indisponible le $jour.";
    }

    return $alertes;
}

/**
 * La personne refuse un service : elle quitte le poste, et le poste affiche
 * « X a refusé » jusqu'à ce que le responsable y mette quelqu'un.
 * Seule la personne concernée refuse (la page passe son propre id).
 */
function planning_refuser(int $module_id, int $culte_id, int $poste_id, int $membre_id): true|string
{
    if ($erreur = planning_erreur_modification($module_id, $culte_id, $poste_id)) {
        return $erreur;
    }
    // Refuser après coup n'a pas de sens : seul le responsable corrige un culte passé
    if (planning_culte_passe(planning_culte($culte_id))) {
        return 'Ce culte est terminé.';
    }

    $base = base();
    $base->beginTransaction();
    try {
        $req = $base->prepare('DELETE FROM planning_affectations WHERE culte_id = ? AND poste_id = ? AND membre_id = ?');
        $req->execute([$culte_id, $poste_id, $membre_id]);
        if ($req->rowCount() === 0) {
            $base->rollBack();
            return 'Tu n\'es pas (ou plus) prévu(e) à ce poste.';
        }
        $base->prepare('INSERT IGNORE INTO planning_refus (culte_id, poste_id, membre_id) VALUES (?, ?, ?)')
             ->execute([$culte_id, $poste_id, $membre_id]);
        $base->commit();
    } catch (Throwable $erreur) {
        $base->rollBack();
        throw $erreur;
    }
    return true;
}

/**
 * Les prochains services d'une personne dans ces modules, du plus proche
 * au plus lointain : culte, module, poste.
 */
function planning_mes_services(int $membre_id, array $modules_ids): array
{
    $modules_ids = array_values(array_map('intval', $modules_ids));
    if ($modules_ids === []) {
        return [];
    }
    $marques = implode(',', array_fill(0, count($modules_ids), '?'));
    $req = base()->prepare(
        "SELECT c.id AS culte_id, c.date_culte, c.heure_debut, c.heure_fin, c.titre,
                m.id AS module_id, m.nom AS module, m.slug, p.id AS poste_id, p.nom AS poste
         FROM planning_affectations a
         JOIN cultes c ON c.id = a.culte_id
         JOIN planning_postes p ON p.id = a.poste_id
         JOIN modules m ON m.id = p.module_id
         WHERE a.membre_id = ? AND p.module_id IN ($marques) AND " . planning_sql_fin('c') . " > ?
         ORDER BY c.date_culte, c.heure_debut, m.ordre, p.ordre"
    );
    $req->execute([$membre_id, ...$modules_ids, date('Y-m-d H:i:s')]);
    return $req->fetchAll();
}

/**
 * Prise « tableau_de_bord » : mes prochains services, tous services
 * confondus (seulement ceux où le Planning est coché), avec un bouton
 * Refuser sur chacun (décision du plan).
 */
function planning_bloc_tableau_de_bord(array $membre, array $modules): ?array
{
    // Administration n'a pas de services à tenir : seuls les vrais services comptent
    $modules = array_filter($modules, fn($m) => $m['type'] !== 'administration');
    if ($modules === []) {
        return null;
    }
    planning_assurer_cultes_du_dimanche();

    return [
        'titre'   => 'Mes prochains services',
        'contenu' => rendre_template_brique('planning', 'tableau-de-bord', [
            'services' => planning_mes_services((int) $membre['id'], array_column($modules, 'id')),
        ]),
    ];
}

// ------------------------------------------------------------
// Mes indisponibilités (Mon compte)
// Elles appartiennent à la personne, pas à un module : déclarées une
// fois, elles valent pour tous ses services.
// ------------------------------------------------------------

const PLANNING_JOURS_MAX_INDISPONIBILITE = 92;   // environ 3 mois d'un coup

/**
 * La page n'a de sens que pour qui fait partie d'au moins un service
 * qui utilise le Planning (décision du plan).
 */
function planning_indisponibilites_visible(array $membre): bool
{
    $req = base()->prepare(
        "SELECT 1 FROM module_membres mm
         JOIN modules m ON m.id = mm.module_id
         JOIN module_briques b ON b.module_id = m.id AND b.brique = 'planning'
         WHERE mm.membre_id = ? AND mm.statut = 'accepte' AND m.type = 'service'
         LIMIT 1"
    );
    $req->execute([$membre['id']]);
    return $req->fetchColumn() !== false;
}

/**
 * Mes jours d'indisponibilité à venir (aujourd'hui compris), du plus proche au plus lointain.
 */
function planning_mes_indisponibilites(int $membre_id): array
{
    $req = base()->prepare('SELECT date_jour FROM indisponibilites WHERE membre_id = ? AND date_jour >= ? ORDER BY date_jour');
    $req->execute([$membre_id, date('Y-m-d')]);
    return $req->fetchAll(PDO::FETCH_COLUMN);
}

/**
 * Déclare des jours entiers d'indisponibilité, du $du au $au compris
 * (un seul jour : $au vide ou égal à $du). Renvoie true ou un message.
 */
function planning_ajouter_indisponibilites(int $membre_id, string $du, string $au): true|string
{
    $debut = DateTimeImmutable::createFromFormat('!Y-m-d', $du);
    $fin = $au === '' ? $debut : DateTimeImmutable::createFromFormat('!Y-m-d', $au);
    if ($debut === false || $fin === false) {
        return 'Choisis une date.';
    }
    if ($debut < new DateTimeImmutable('today')) {
        return 'Cette date est déjà passée.';
    }
    if ($fin < $debut) {
        return 'La date de fin doit être après la date de début.';
    }
    if ($debut->diff($fin)->days >= PLANNING_JOURS_MAX_INDISPONIBILITE) {
        return 'Au maximum ' . PLANNING_JOURS_MAX_INDISPONIBILITE . ' jours d\'un coup.';
    }

    $req = base()->prepare('INSERT IGNORE INTO indisponibilites (membre_id, date_jour) VALUES (?, ?)');
    for ($jour = $debut; $jour <= $fin; $jour = $jour->modify('+1 day')) {
        $req->execute([$membre_id, $jour->format('Y-m-d')]);
    }
    return true;
}

function planning_supprimer_indisponibilite(int $membre_id, string $date): void
{
    base()->prepare('DELETE FROM indisponibilites WHERE membre_id = ? AND date_jour = ?')->execute([$membre_id, $date]);
}

/**
 * Mes services prévus un jour où je me suis dit indisponible : je dois
 * les refuser moi-même, sinon le responsable croit que je viens.
 * Renvoie [date => [services...]].
 */
function planning_services_pendant_indisponibilites(int $membre_id): array
{
    $req = base()->prepare(
        "SELECT c.id AS culte_id, c.date_culte, c.titre, m.nom AS module, m.slug, p.id AS poste_id, p.nom AS poste
         FROM planning_affectations a
         JOIN cultes c ON c.id = a.culte_id
         JOIN planning_postes p ON p.id = a.poste_id
         JOIN modules m ON m.id = p.module_id
         JOIN indisponibilites i ON i.membre_id = a.membre_id AND i.date_jour = c.date_culte
         WHERE a.membre_id = ? AND " . planning_sql_fin('c') . " > ?
         ORDER BY c.date_culte, m.ordre, p.ordre"
    );
    $req->execute([$membre_id, date('Y-m-d H:i:s')]);

    $resultat = [];
    foreach ($req->fetchAll() as $ligne) {
        $resultat[$ligne['date_culte']][] = $ligne;
    }
    return $resultat;
}

// ------------------------------------------------------------
// Prévenir l'équipe par WhatsApp (gratuit : un lien par personne,
// message déjà écrit, et un message de groupe à copier-coller)
// Texte fixe pour commencer (décision du plan), modifiable plus tard.
// ------------------------------------------------------------

/**
 * Les personnes programmées à ce culte dans ce module, avec leur numéro et
 * leurs postes, et le lien WhatsApp avec leur message tout prêt.
 */
function planning_a_prevenir(int $module_id, array $culte, string $nom_module): array
{
    $req = base()->prepare(
        'SELECT mb.id, mb.prenom, mb.nom, mb.telephone, p.nom AS poste
         FROM planning_affectations a
         JOIN planning_postes p ON p.id = a.poste_id
         JOIN membres mb ON mb.id = a.membre_id
         WHERE a.culte_id = ? AND p.module_id = ?
         ORDER BY mb.prenom, mb.nom, p.ordre'
    );
    $req->execute([$culte['id'], $module_id]);

    $personnes = [];
    foreach ($req->fetchAll() as $l) {
        $personnes[(int) $l['id']] ??= ['prenom' => $l['prenom'], 'nom' => $l['nom'], 'telephone' => $l['telephone'], 'postes' => []];
        $personnes[(int) $l['id']]['postes'][] = $l['poste'];
    }

    foreach ($personnes as &$p) {
        $message = 'Bonjour ' . $p['prenom'] . ', tu es programmé(e) au service ' . $nom_module . ' ('
                 . implode(', ', $p['postes']) . ') pour le ' . mb_strtolower(planning_nom_culte($culte))
                 . ', à ' . heure_courte($culte['heure_debut']) . '. Merci !';
        $p['lien'] = lien_whatsapp((string) $p['telephone'], $message);
    }
    unset($p);

    return array_values($personnes);
}

/**
 * Le message pour le groupe WhatsApp du service, à copier-coller :
 * le culte, puis chaque poste avec qui y est (« à pourvoir » s'il est vide).
 */
function planning_message_groupe(int $module_id, array $culte, string $nom_module): string
{
    $grille = planning_grille($module_id, [(int) $culte['id']])[(int) $culte['id']] ?? [];
    $lignes = [$nom_module . ' — ' . planning_nom_culte($culte) . ', ' . heure_courte($culte['heure_debut']), ''];
    foreach (planning_postes($module_id) as $poste) {
        $case = $grille[(int) $poste['id']];
        if ($case['inutile']) {
            continue; // pas besoin de ce poste : rien à annoncer
        }
        $qui = array_map(fn($m) => $m['prenom'] . ' ' . $m['nom'], $case['affectes']);
        $lignes[] = $poste['nom'] . ' : ' . ($qui ? implode(', ', $qui) : 'à pourvoir');
    }
    $lignes[] = '';
    $lignes[] = 'Merci à tous !';
    return implode("\n", $lignes);
}

// ------------------------------------------------------------
// Vue d'ensemble dans Administration : les postes encore vides
// ------------------------------------------------------------

/**
 * Les services que la personne voit dans la vue d'ensemble : tous pour un
 * admin, les siens pour un responsable (décision du plan : jamais ceux des
 * autres). Seulement ceux qui utilisent le Planning.
 */
function planning_services_suivis(array $membre): array
{
    $services = base()->query(
        "SELECT m.id, m.nom, m.slug FROM modules m
         JOIN module_briques b ON b.module_id = m.id AND b.brique = 'planning'
         WHERE m.type = 'service'
         ORDER BY m.ordre, m.nom"
    )->fetchAll();

    if (est_admin($membre)) {
        return $services;
    }
    $les_siens = services_geres_par($membre);
    return array_values(array_filter($services, fn($s) => in_array((int) $s['id'], $les_siens, true)));
}

/**
 * Pour la vue d'ensemble : le planning complet de chaque service suivi,
 * pour ces cultes (la même chose que ce que voient les membres dans leur
 * module). Renvoie une liste de services : ['service' => …, 'postes' => …,
 * 'grille' => [culte_id => [poste_id => affectes/inutile/refus]]].
 * Les services sans poste n'ont rien à montrer : ils sont laissés de côté.
 */
function planning_plannings_services(array $services, array $cultes): array
{
    $resultat = [];
    foreach ($services as $service) {
        $postes = planning_postes((int) $service['id']);
        if ($postes === []) {
            continue;
        }
        $resultat[] = [
            'service' => $service,
            'postes'  => $postes,
            'grille'  => planning_grille((int) $service['id'], array_column($cultes, 'id')),
        ];
    }
    return $resultat;
}

/**
 * Le nombre de postes vides (ni personne, ni « pas besoin ») d'un service à un culte.
 */
function planning_nombre_vides(array $cases): int
{
    return count(array_filter($cases, fn($case) => !$case['inutile'] && !$case['affectes']));
}

// ------------------------------------------------------------
// Les cultes dans le Calendrier (prise « calendrier »)
// ------------------------------------------------------------

/**
 * Les cultes entre deux dates (incluses), pour le Calendrier. Si la personne
 * sert à un culte, on le précise (« tu sers : Média (Photo) ») et l'élément
 * est marqué « pour moi » : c'est ce qui part dans son agenda personnel.
 */
function planning_elements_calendrier(array $membre, string $du, string $au): array
{
    planning_assurer_cultes_du_dimanche();

    $req = base()->prepare('SELECT * FROM cultes WHERE date_culte BETWEEN ? AND ? ORDER BY date_culte, heure_debut');
    $req->execute([$du, $au]);
    $cultes = $req->fetchAll();
    if ($cultes === []) {
        return [];
    }

    // Mes services à ces cultes, tous services confondus
    $ids = array_column($cultes, 'id');
    $marques = implode(',', array_fill(0, count($ids), '?'));
    $req = base()->prepare(
        "SELECT a.culte_id, m.nom AS module, p.nom AS poste
         FROM planning_affectations a
         JOIN planning_postes p ON p.id = a.poste_id
         JOIN modules m ON m.id = p.module_id
         WHERE a.membre_id = ? AND a.culte_id IN ($marques)
         ORDER BY m.ordre, p.ordre"
    );
    $req->execute([$membre['id'], ...$ids]);
    $mes_services = [];
    foreach ($req->fetchAll() as $l) {
        $mes_services[(int) $l['culte_id']][] = $l['module'] . ' (' . $l['poste'] . ')';
    }

    $elements = [];
    foreach ($cultes as $culte) {
        $services = $mes_services[(int) $culte['id']] ?? [];
        $elements[] = [
            'date'        => $culte['date_culte'],
            'heure_debut' => $culte['heure_debut'],
            'heure_fin'   => $culte['heure_fin'],
            'titre'       => $culte['titre'] ?: (PLANNING_TYPES[$culte['type']] ?? 'Culte'),
            'detail'      => $services ? 'Tu sers : ' . implode(', ', $services) : null,
            'lien'        => null,
            'pour_moi'    => $services !== [],
            // Le culte du dimanche revient chaque semaine : masquable dans la Liste du Calendrier
            'habituel'    => $culte['type'] === 'dimanche',
        ];
    }
    return $elements;
}

// ------------------------------------------------------------
// Prises pour les autres briques
// ------------------------------------------------------------

/**
 * Prise « postes_du_module » : [poste_id => nom], dans l'ordre du module.
 */
function planning_postes_du_module(int $module_id): array
{
    return array_column(planning_postes($module_id), 'nom', 'id');
}

/**
 * Prise « postes_tenus » : les postes que la personne tient dans ce module,
 * à un culte de ce jour-là. Un refus enlève l'affectation : il ne compte donc pas.
 */
function planning_postes_tenus(int $module_id, int $membre_id, string $date): array
{
    $req = base()->prepare(
        'SELECT DISTINCT a.poste_id FROM planning_affectations a
         JOIN cultes c ON c.id = a.culte_id
         JOIN planning_postes p ON p.id = a.poste_id
         WHERE p.module_id = ? AND a.membre_id = ? AND c.date_culte = ?'
    );
    $req->execute([$module_id, $membre_id, $date]);
    return array_map('intval', $req->fetchAll(PDO::FETCH_COLUMN));
}
