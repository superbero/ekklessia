<?php
declare(strict_types=1);

// ============================================================
// Brique Enfants : la logique (requêtes, vérifications, fichiers d'appel).
// Chaque fonction qui touche aux données reçoit l'id du module en premier
// et filtre dessus (règle des données).
// ============================================================

const ENFANTS_LONGUEUR_GROUPE   = 60;
const ENFANTS_LONGUEUR_PARENT   = 150;
const ENFANTS_LONGUEUR_A_SAVOIR = 500;

// ------------------------------------------------------------
// Groupes
// ------------------------------------------------------------

function enfants_groupes(int $module_id): array
{
    $req = base()->prepare('SELECT id, nom, poste_id, ordre FROM enfants_groupes WHERE module_id = ? ORDER BY ordre, nom');
    $req->execute([$module_id]);
    return $req->fetchAll();
}

function enfants_groupe(int $module_id, int $groupe_id): ?array
{
    $req = base()->prepare('SELECT id, nom, poste_id FROM enfants_groupes WHERE id = ? AND module_id = ?');
    $req->execute([$groupe_id, $module_id]);
    return $req->fetch() ?: null;
}

/**
 * Les postes du module, demandés au Planning par une prise (Enfants ne le
 * connaît pas par son nom) : [poste_id => nom]. Vide si le Planning n'est
 * pas coché dans le module.
 */
function enfants_postes(array $module): array
{
    $postes = [];
    foreach (contributions_module('postes_du_module', $module) as $liste) {
        $postes += $liste;
    }
    return $postes;
}

/**
 * Vérifie le nom et le poste d'un groupe. Renvoie ['nom', 'poste_id'] ou le message d'erreur.
 */
function enfants_preparer_groupe(array $module, string $nom, int $poste_id, ?int $sauf_groupe_id = null): array|string
{
    if ($nom === '') {
        return 'Donne un nom au groupe.';
    }
    if (mb_strlen($nom) > ENFANTS_LONGUEUR_GROUPE) {
        return 'Le nom est trop long (' . ENFANTS_LONGUEUR_GROUPE . ' caractères au plus).';
    }
    $req = base()->prepare('SELECT 1 FROM enfants_groupes WHERE module_id = ? AND nom = ? AND id <> ?');
    $req->execute([$module['id'], $nom, $sauf_groupe_id ?? 0]);
    if ($req->fetchColumn() !== false) {
        return 'Un groupe porte déjà ce nom.';
    }
    // Seulement un vrai poste du module : pas un id glissé dans le formulaire
    return ['nom' => $nom, 'poste_id' => isset(enfants_postes($module)[$poste_id]) ? $poste_id : null];
}

function enfants_creer_groupe(array $module, string $nom, int $poste_id): true|string
{
    $groupe = enfants_preparer_groupe($module, $nom, $poste_id);
    if (is_string($groupe)) {
        return $groupe;
    }
    $req = base()->prepare(
        'INSERT INTO enfants_groupes (module_id, nom, poste_id, ordre)
         SELECT ?, ?, ?, COALESCE(MAX(ordre), 0) + 1 FROM enfants_groupes WHERE module_id = ?'
    );
    $req->execute([$module['id'], $groupe['nom'], $groupe['poste_id'], $module['id']]);
    return true;
}

function enfants_modifier_groupe(array $module, int $groupe_id, string $nom, int $poste_id): true|string
{
    $groupe = enfants_preparer_groupe($module, $nom, $poste_id, $groupe_id);
    if (is_string($groupe)) {
        return $groupe;
    }
    $req = base()->prepare('UPDATE enfants_groupes SET nom = ?, poste_id = ? WHERE id = ? AND module_id = ?');
    $req->execute([$groupe['nom'], $groupe['poste_id'], $groupe_id, $module['id']]);
    return true;
}

/**
 * Supprime un groupe : ses enfants restent, « sans groupe » ; ses appels
 * restent dans l'historique (avec le nom du groupe recopié).
 */
function enfants_supprimer_groupe(int $module_id, int $groupe_id): void
{
    $req = base()->prepare('DELETE FROM enfants_groupes WHERE id = ? AND module_id = ?');
    $req->execute([$groupe_id, $module_id]);
}

function enfants_deplacer_groupe(int $module_id, int $groupe_id, string $sens): void
{
    $ids = array_column(enfants_groupes($module_id), 'id');
    $req = base()->prepare('UPDATE enfants_groupes SET ordre = ? WHERE id = ? AND module_id = ?');
    foreach (nouvel_ordre($ids, $groupe_id, $sens) as $position => $id) {
        $req->execute([$position + 1, $id, $module_id]);
    }
}

// ------------------------------------------------------------
// Enfants
// ------------------------------------------------------------

/**
 * Tous les enfants du module, rangés par groupe (dans l'ordre des groupes,
 * « sans groupe » à la fin) puis par prénom.
 */
function enfants_lister(int $module_id): array
{
    $req = base()->prepare(
        'SELECT e.*, g.nom AS groupe FROM enfants e
         LEFT JOIN enfants_groupes g ON g.id = e.groupe_id
         WHERE e.module_id = ?
         ORDER BY g.id IS NULL, g.ordre, g.nom, e.prenom, e.nom'
    );
    $req->execute([$module_id]);
    return $req->fetchAll();
}

function enfants_enfant(int $module_id, int $enfant_id): ?array
{
    $req = base()->prepare('SELECT * FROM enfants WHERE id = ? AND module_id = ?');
    $req->execute([$enfant_id, $module_id]);
    return $req->fetch() ?: null;
}

/**
 * Une date tapée (AAAA-MM-JJ, envoyée par le champ date) qui existe vraiment.
 */
function enfants_date_valable(string $date): bool
{
    $lue = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
    return $lue !== false && $lue->format('Y-m-d') === $date;
}

/**
 * Vérifie le formulaire d'un enfant. Renvoie ['valeurs' => […]] si tout va
 * bien, sinon ['erreurs' => [champ => message]].
 */
function enfants_preparer(int $module_id, array $saisie): array
{
    $erreurs = [];
    $v = [
        'prenom'   => $saisie['prenom'],
        'nom'      => $saisie['nom'],
        'a_savoir' => $saisie['a_savoir'],
    ];

    if ($e = erreur_nom($v['prenom'], 'prénom')) $erreurs['prenom'] = $e;
    if ($e = erreur_nom($v['nom'], 'nom'))       $erreurs['nom'] = $e;

    $aujourdhui = date('Y-m-d');
    if (!enfants_date_valable($saisie['date_naissance']) || $saisie['date_naissance'] > $aujourdhui) {
        $erreurs['date_naissance'] = 'Indique une date de naissance valable.';
    }
    $v['date_naissance'] = $saisie['date_naissance'];

    $groupe_id = (int) $saisie['groupe_id'];
    $v['groupe_id'] = $groupe_id > 0 && enfants_groupe($module_id, $groupe_id) !== null ? $groupe_id : null;

    // Premier parent : obligatoire. Deuxième : tout ou rien.
    foreach ([1, 2] as $n) {
        $nom = $saisie["parent{$n}_nom"];
        $tel_tape = $saisie["parent{$n}_telephone"];
        $tel = normaliser_telephone($tel_tape);
        if ($n === 2 && $nom === '' && $tel_tape === '') {
            $v['parent2_nom'] = $v['parent2_telephone'] = null;
            continue;
        }
        if ($nom === '') {
            $erreurs["parent{$n}_nom"] = 'Indique le nom du parent.';
        } elseif (mb_strlen($nom) > ENFANTS_LONGUEUR_PARENT) {
            $erreurs["parent{$n}_nom"] = 'Ce nom est trop long.';
        }
        if ($tel === '') {
            $erreurs["parent{$n}_telephone"] = 'Ce numéro n\'est pas valable. Exemple : 06 12 34 56 78';
        }
        $v["parent{$n}_nom"] = $nom;
        $v["parent{$n}_telephone"] = $tel;
    }

    if (mb_strlen($v['a_savoir']) > ENFANTS_LONGUEUR_A_SAVOIR) {
        $erreurs['a_savoir'] = 'C\'est trop long (' . ENFANTS_LONGUEUR_A_SAVOIR . ' caractères au plus).';
    }

    // Pas d'enfant sans l'accord des parents (décision de Shirel)
    if (!$saisie['accord']) {
        $erreurs['accord'] = 'Les parents doivent avoir donné leur accord pour qu\'on enregistre leur enfant.';
    } elseif (!enfants_date_valable($saisie['accord_le']) || $saisie['accord_le'] > $aujourdhui) {
        $erreurs['accord'] = 'Indique la date de l\'accord des parents.';
    }
    $v['accord_le'] = $saisie['accord_le'];

    return $erreurs ? ['erreurs' => $erreurs] : ['valeurs' => $v];
}

const ENFANTS_COLONNES = ['groupe_id', 'prenom', 'nom', 'date_naissance', 'parent1_nom', 'parent1_telephone',
                          'parent2_nom', 'parent2_telephone', 'a_savoir', 'accord_le'];

function enfants_ajouter(int $module_id, array $valeurs, int $par): int
{
    $colonnes = implode(', ', ENFANTS_COLONNES);
    $marques = implode(', ', array_fill(0, count(ENFANTS_COLONNES), '?'));
    $req = base()->prepare("INSERT INTO enfants (module_id, ajoute_par, $colonnes) VALUES (?, ?, $marques)");
    $req->execute([$module_id, $par, ...array_map(fn($c) => $valeurs[$c], ENFANTS_COLONNES)]);
    return (int) base()->lastInsertId();
}

function enfants_modifier(int $module_id, int $enfant_id, array $valeurs): void
{
    $affectations = implode(', ', array_map(fn($c) => "$c = ?", ENFANTS_COLONNES));
    $req = base()->prepare("UPDATE enfants SET $affectations WHERE id = ? AND module_id = ?");
    $req->execute([...array_map(fn($c) => $valeurs[$c], ENFANTS_COLONNES), $enfant_id, $module_id]);
}

/**
 * Supprime un enfant. Ses présences passées restent dans l'historique des
 * appels, avec son nom recopié (tous les appels sont gardés).
 */
function enfants_supprimer(int $module_id, int $enfant_id): void
{
    $req = base()->prepare('DELETE FROM enfants WHERE id = ? AND module_id = ?');
    $req->execute([$enfant_id, $module_id]);
}

function enfants_age(string $date_naissance): int
{
    return (new DateTimeImmutable($date_naissance))->diff(new DateTimeImmutable('today'))->y;
}

// ------------------------------------------------------------
// Appel
// ------------------------------------------------------------

/**
 * Les groupes dont la personne peut faire l'appel ce jour-là : tous pour
 * le responsable et les admins ; pour un moniteur, ceux dont il tient le
 * poste dans le Planning ce jour-là (décision de Shirel).
 */
function enfants_groupes_appelables(array $membre, array $module, string $date, bool $gestion): array
{
    $groupes = enfants_groupes((int) $module['id']);
    if ($gestion) {
        return $groupes;
    }
    $postes = [];
    foreach (contributions_module('postes_tenus', $module, (int) $membre['id'], $date) as $liste) {
        $postes = [...$postes, ...$liste];
    }
    return array_values(array_filter($groupes, fn($g) => $g['poste_id'] !== null && in_array((int) $g['poste_id'], $postes, true)));
}

/**
 * L'appel d'un groupe à une date, s'il a déjà été fait (avec qui l'a fait).
 */
function enfants_appel(int $module_id, int $groupe_id, string $date): ?array
{
    $req = base()->prepare(
        "SELECT a.id, a.fait_le, CONCAT(mb.prenom, ' ', mb.nom) AS fait_par
         FROM enfants_appels a LEFT JOIN membres mb ON mb.id = a.fait_par
         WHERE a.module_id = ? AND a.groupe_id = ? AND a.date_appel = ?"
    );
    $req->execute([$module_id, $groupe_id, $date]);
    return $req->fetch() ?: null;
}

/**
 * Les enfants à appeler : ceux du groupe aujourd'hui, plus ceux déjà notés
 * dans cet appel s'il existe (un enfant changé de groupe depuis reste dans
 * l'appel corrigé). Renvoie [enfant_id => ['nom' => …, 'present' => ?bool]].
 */
function enfants_liste_appel(int $module_id, int $groupe_id, ?array $appel): array
{
    $liste = [];
    if ($appel !== null) {
        $req = base()->prepare(
            "SELECT p.enfant_id, COALESCE(CONCAT(e.prenom, ' ', e.nom), p.enfant_nom) AS nom, p.present
             FROM enfants_presences p LEFT JOIN enfants e ON e.id = p.enfant_id
             WHERE p.appel_id = ? AND p.enfant_id IS NOT NULL"
        );
        $req->execute([$appel['id']]);
        foreach ($req->fetchAll() as $ligne) {
            $liste[(int) $ligne['enfant_id']] = ['nom' => $ligne['nom'], 'present' => (bool) $ligne['present']];
        }
    }

    $req = base()->prepare("SELECT id, CONCAT(prenom, ' ', nom) AS nom FROM enfants WHERE module_id = ? AND groupe_id = ?");
    $req->execute([$module_id, $groupe_id]);
    foreach ($req->fetchAll() as $enfant) {
        $liste[(int) $enfant['id']] ??= ['nom' => $enfant['nom'], 'present' => null];
    }

    uasort($liste, fn($a, $b) => strnatcasecmp($a['nom'], $b['nom']));
    return $liste;
}

/**
 * Enregistre l'appel d'un groupe : les cochés sont présents, les autres absents.
 * Refaire l'appel le remplace (on garde qui l'a fait en dernier, et quand).
 */
function enfants_enregistrer_appel(int $module_id, array $groupe, string $date, array $presents_ids, int $par): void
{
    $base = base();
    $base->beginTransaction();
    try {
        $req = $base->prepare(
            'INSERT INTO enfants_appels (module_id, groupe_id, groupe_nom, date_appel, fait_par, fait_le)
             VALUES (?, ?, ?, ?, ?, NOW())
             ON DUPLICATE KEY UPDATE groupe_nom = VALUES(groupe_nom), fait_par = VALUES(fait_par), fait_le = NOW()'
        );
        $req->execute([$module_id, $groupe['id'], $groupe['nom'], $date, $par]);
        $appel = enfants_appel($module_id, (int) $groupe['id'], $date);

        $liste = enfants_liste_appel($module_id, (int) $groupe['id'], $appel);
        $presents = array_map('intval', $presents_ids);

        // Les enfants supprimés depuis (enfant_id NULL) gardent leur ligne : l'historique reste entier
        $base->prepare('DELETE FROM enfants_presences WHERE appel_id = ? AND enfant_id IS NOT NULL')->execute([$appel['id']]);
        $req = $base->prepare('INSERT INTO enfants_presences (appel_id, enfant_id, enfant_nom, present) VALUES (?, ?, ?, ?)');
        foreach ($liste as $enfant_id => $enfant) {
            $req->execute([$appel['id'], $enfant_id, $enfant['nom'], in_array($enfant_id, $presents, true) ? 1 : 0]);
        }
        $base->commit();
    } catch (Throwable $erreur) {
        $base->rollBack();
        throw $erreur;
    }
}

// ------------------------------------------------------------
// Fichiers d'appel (dans le dossier Fichiers du module)
// ------------------------------------------------------------

/**
 * L'année scolaire d'une date : de septembre à août.
 * Ex : '2027-03-14' → ['debut' => '2026-09-01', 'fin' => '2027-08-31', 'libelle' => '2026-2027']
 */
function enfants_annee_scolaire(string $date): array
{
    $jour = new DateTimeImmutable($date);
    $debut = (int) $jour->format('n') >= 9 ? (int) $jour->format('Y') : (int) $jour->format('Y') - 1;
    return ['debut' => "$debut-09-01", 'fin' => ($debut + 1) . '-08-31', 'libelle' => $debut . '-' . ($debut + 1)];
}

/**
 * Prise « fichiers_generes » : pour chaque année scolaire qui a des appels
 * (et toujours l'année en cours), « Appel … » et « Présences … ».
 */
function enfants_fichiers_generes(int $module_id): array
{
    $req = base()->prepare('SELECT date_appel, fait_le FROM enfants_appels WHERE module_id = ? ORDER BY date_appel');
    $req->execute([$module_id]);

    $annees = [enfants_annee_scolaire(date('Y-m-d'))['libelle'] => null];
    foreach ($req->fetchAll() as $appel) {
        $libelle = enfants_annee_scolaire($appel['date_appel'])['libelle'];
        $annees[$libelle] = max($annees[$libelle] ?? '', $appel['fait_le']);
    }
    krsort($annees);   // la plus récente en haut

    $fichiers = [];
    foreach ($annees as $libelle => $modifie_le) {
        // Rangés dans un dossier « Appels » fabriqué automatiquement (décision de Shirel)
        $fichiers[] = ['cle' => 'appel-' . $libelle,     'nom' => "Appel $libelle.csv",     'modifie_le' => $modifie_le ?: null, 'dossier' => 'Appels'];
        $fichiers[] = ['cle' => 'presences-' . $libelle, 'nom' => "Présences $libelle.csv", 'modifie_le' => $modifie_le ?: null, 'dossier' => 'Appels'];
    }
    return $fichiers;
}

/**
 * Prise « fichier_genere » : fabrique le fichier demandé, ou null.
 */
function enfants_fichier_genere(int $module_id, string $cle): ?array
{
    if (!preg_match('/^(appel|presences)-(\d{4})-(\d{4})$/', $cle, $m) || (int) $m[3] !== (int) $m[2] + 1) {
        return null;
    }
    $annee = enfants_annee_scolaire($m[2] . '-09-01');

    $req = base()->prepare(
        "SELECT a.date_appel, a.groupe_nom, p.enfant_id, COALESCE(CONCAT(e.prenom, ' ', e.nom), p.enfant_nom) AS enfant,
                p.present, COALESCE(CONCAT(mb.prenom, ' ', mb.nom), 'Ancien membre') AS fait_par
         FROM enfants_appels a
         JOIN enfants_presences p ON p.appel_id = a.id
         LEFT JOIN enfants e ON e.id = p.enfant_id
         LEFT JOIN enfants_groupes g ON g.id = a.groupe_id
         LEFT JOIN membres mb ON mb.id = a.fait_par
         WHERE a.module_id = ? AND a.date_appel BETWEEN ? AND ?
         ORDER BY a.date_appel, g.ordre, a.groupe_nom, enfant"
    );
    $req->execute([$module_id, $annee['debut'], $annee['fin']]);
    $lignes = $req->fetchAll();

    if ($m[1] === 'appel') {
        // Un appel après l'autre : une ligne par enfant, et une ligne vide
        // entre deux jours pour qu'on les distingue d'un coup d'œil (demande de Shirel)
        $tableau = [['Date', 'Groupe', 'Enfant', 'Présent', 'Appel fait par']];
        $jour_precedent = null;
        foreach ($lignes as $l) {
            if ($jour_precedent !== null && $l['date_appel'] !== $jour_precedent) {
                $tableau[] = [''];
            }
            $jour_precedent = $l['date_appel'];
            $tableau[] = [date('d/m/Y', strtotime($l['date_appel'])), $l['groupe_nom'], $l['enfant'], $l['present'] ? 'Oui' : 'Non', $l['fait_par']];
        }
        return ['nom' => "Appel {$annee['libelle']}.csv", 'type' => 'text/csv', 'contenu' => enfants_csv($tableau)];
    }

    // Présences : une ligne par enfant, une colonne par jour d'appel, le total au bout.
    // P = présent, A = absent, vide = pas dans l'appel ce jour-là.
    $dates = array_values(array_unique(array_column($lignes, 'date_appel')));
    $enfants = [];
    foreach ($lignes as $l) {
        // Un enfant supprimé n'a plus d'id : on le reconnaît à son nom recopié
        $cle_enfant = $l['enfant_id'] !== null ? 'id' . $l['enfant_id'] : 'nom' . $l['enfant'];
        $enfants[$cle_enfant] ??= ['groupe' => $l['groupe_nom'], 'enfant' => $l['enfant'], 'jours' => []];
        $enfants[$cle_enfant]['groupe'] = $l['groupe_nom'];   // le groupe du dernier appel
        $enfants[$cle_enfant]['jours'][$l['date_appel']] = (bool) $l['present'];
    }
    usort($enfants, fn($a, $b) => [$a['groupe'], $a['enfant']] <=> [$b['groupe'], $b['enfant']]);

    $tableau = [['Groupe', 'Enfant', ...array_map(fn($d) => date('d/m/Y', strtotime($d)), $dates), 'Total']];
    foreach ($enfants as $e) {
        $ligne = [$e['groupe'], $e['enfant']];
        foreach ($dates as $d) {
            $ligne[] = !array_key_exists($d, $e['jours']) ? '' : ($e['jours'][$d] ? 'P' : 'A');
        }
        $ligne[] = count(array_filter($e['jours'])) . '/' . count($e['jours']);
        $tableau[] = $ligne;
    }
    return ['nom' => "Présences {$annee['libelle']}.csv", 'type' => 'text/csv', 'contenu' => enfants_csv($tableau)];
}

/**
 * Un tableau en CSV lisible par Excel en français : point-virgule entre les
 * colonnes, et la marque UTF-8 au début pour que les accents s'affichent bien.
 */
function enfants_csv(array $tableau): string
{
    $flux = fopen('php://temp', 'r+');
    if ($flux === false) {
        throw new RuntimeException('Impossible de préparer le fichier CSV');
    }
    foreach ($tableau as $ligne) {
        fputcsv($flux, $ligne, ';', '"', '');
    }
    rewind($flux);
    $csv = stream_get_contents($flux);
    fclose($flux);
    return "\u{FEFF}" . $csv;
}

// ------------------------------------------------------------
// Pour les documents (prise « personnes_documents »)
// ------------------------------------------------------------

/**
 * Les enfants du module, rangés par groupe, avec ce qu'un document peut
 * reprendre tout seul : {enfant}, {parent}, {telephone_parent}…
 */
function enfants_personnes_documents(int $module_id): array
{
    $champs = [
        'enfant'            => 'Prénom et nom de l\'enfant',
        'prenom_enfant'     => 'Prénom de l\'enfant',
        'date_naissance'    => 'Date de naissance',
        'age'               => 'Âge',
        'groupe'            => 'Groupe',
        'parent'            => 'Parent 1',
        'telephone_parent'  => 'Téléphone du parent 1',
        'parent2'           => 'Parent 2',
        'telephone_parent2' => 'Téléphone du parent 2',
    ];

    $groupes = [];
    foreach (enfants_lister($module_id) as $e) {
        $nom = $e['prenom'] . ' ' . $e['nom'];
        $groupes[$e['groupe'] ?? 'Sans groupe'][(int) $e['id']] = [
            'nom'     => $nom,
            'valeurs' => [
                'enfant'            => $nom,
                'prenom_enfant'     => $e['prenom'],
                'date_naissance'    => date('d/m/Y', strtotime($e['date_naissance'])),
                'age'               => enfants_age($e['date_naissance']) . ' ans',
                'groupe'            => $e['groupe'] ?? '',
                'parent'            => $e['parent1_nom'],
                'telephone_parent'  => afficher_telephone($e['parent1_telephone']),
                'parent2'           => $e['parent2_nom'] ?? '',
                'telephone_parent2' => afficher_telephone($e['parent2_telephone'] ?? ''),
            ],
        ];
    }
    return ['titre' => 'Enfants', 'champs' => $champs, 'groupes' => $groupes];
}

/**
 * Prise « robot » : les appels sont gardés 3 ans après la fin de leur année
 * scolaire, puis effacés (durée annoncée dans la page confidentialité, RGPD).
 * Ex : en novembre 2026, on garde 2023-2024, 2024-2025, 2025-2026 et l'année
 * en cours ; tout ce qui est avant le 1er septembre 2023 est effacé.
 */
function enfants_robot(): ?string
{
    $debut_annee = new DateTimeImmutable(enfants_annee_scolaire(date('Y-m-d'))['debut']);
    $limite = $debut_annee->modify('-3 years')->format('Y-m-d');
    $req = base()->prepare('DELETE FROM enfants_appels WHERE date_appel < ?');
    $req->execute([$limite]);
    $effaces = $req->rowCount();
    return $effaces > 0 ? "Enfants : $effaces appel(s) de plus de 3 ans effacé(s)." : null;
}

// ------------------------------------------------------------
// Anniversaires
// ------------------------------------------------------------

/**
 * Les anniversaires des enfants du module, de janvier à décembre (décision
 * de Shirel). Chacun avec la date de son prochain anniversaire, l'âge qu'il
 * aura ce jour-là et le nombre de jours d'ici là.
 */
function enfants_anniversaires(int $module_id): array
{
    $req = base()->prepare(
        'SELECT e.id, e.prenom, e.nom, e.date_naissance, g.nom AS groupe
         FROM enfants e LEFT JOIN enfants_groupes g ON g.id = e.groupe_id
         WHERE e.module_id = ?
         ORDER BY MONTH(e.date_naissance), DAY(e.date_naissance), e.prenom'
    );
    $req->execute([$module_id]);

    $aujourdhui = new DateTimeImmutable('today');
    $anniversaires = [];
    foreach ($req->fetchAll() as $enfant) {
        $naissance = new DateTimeImmutable($enfant['date_naissance']);
        // Le prochain anniversaire : cette année, ou l'an prochain s'il est passé.
        // Né un 29 février : fêté le 1er mars les années sans 29 février.
        $prochain = $aujourdhui->setDate((int) $aujourdhui->format('Y'), (int) $naissance->format('n'), (int) $naissance->format('j'));
        if ($prochain < $aujourdhui) {
            $prochain = $prochain->modify('+1 year');
        }
        $enfant['prochain'] = $prochain->format('Y-m-d');
        $enfant['age_futur'] = (int) $prochain->format('Y') - (int) $naissance->format('Y');
        $enfant['dans'] = (int) $aujourdhui->diff($prochain)->days;
        $anniversaires[] = $enfant;
    }
    return $anniversaires;
}
