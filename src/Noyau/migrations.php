<?php
declare(strict_types=1);

// ============================================================
// LES MIGRATIONS : les changements de la base, dans l'ordre.
//
// Deux endroits :
//   migrations/NNN_nom.sql                         → le noyau, enregistré « noyau/NNN_nom »
//   src/Briques/{code}/migrations/NNN_nom.sql      → une brique, enregistré « {code}/NNN_nom »
// Chaque brique apporte ainsi ses propres tables, sans toucher au noyau.
//
// La table `migrations` retient celles qui sont passées. La page
// /migrations (admins) montre celles qui restent et les lance dans
// l'ordre : d'abord le noyau, puis chaque brique, par numéro.
//
// Règles pour écrire une migration :
//   - ne jamais modifier une migration déjà passée : en écrire une nouvelle ;
//   - ALTER TABLE / CREATE TABLE, jamais de réimport du schéma ;
//   - ne pas y écrire l'INSERT INTO migrations : l'outil s'en charge
//     (les deux premières le font encore, l'outil le tolère) ;
//   - sauvegarder la base avant de lancer.
// ============================================================

/**
 * Toutes les migrations présentes dans le code, dans l'ordre où elles doivent passer.
 * Renvoie une liste de ['nom' => 'noyau/001_noyau', 'fichier' => chemin complet].
 */
function migrations_disponibles(): array
{
    $liste = [];

    foreach (fichiers_migration(RACINE . '/migrations') as $fichier) {
        $liste[] = ['nom' => 'noyau/' . basename($fichier, '.sql'), 'fichier' => $fichier];
    }

    foreach (array_keys(briques_existantes()) as $code) {
        foreach (fichiers_migration(DOSSIER_BRIQUES . '/' . $code . '/migrations') as $fichier) {
            $liste[] = ['nom' => $code . '/' . basename($fichier, '.sql'), 'fichier' => $fichier];
        }
    }

    return $liste;
}

/**
 * Les fichiers NNN_nom.sql d'un dossier, triés par numéro.
 * Un fichier mal nommé est signalé plutôt qu'ignoré : sinon il ne
 * passerait jamais, sans que personne ne s'en aperçoive (leçon n°3).
 */
function fichiers_migration(string $dossier): array
{
    $fichiers = glob($dossier . '/*.sql') ?: [];
    foreach ($fichiers as $fichier) {
        if (!preg_match('/^\d{3}_[a-z0-9_]+\.sql$/', basename($fichier))) {
            throw new LogicException('Migration mal nommée (attendu : 001_nom_en_minuscules.sql) : ' . $fichier);
        }
    }
    sort($fichiers, SORT_STRING); // 001, 002... : l'ordre alphabétique est l'ordre des numéros
    return $fichiers;
}

/**
 * Les migrations déjà passées : [nom => date].
 * Si la table `migrations` n'existe pas encore (base vide), rien n'est passé.
 */
function migrations_passees(): array
{
    try {
        $lignes = base()->query('SELECT nom, passee_le FROM migrations')->fetchAll();
    } catch (PDOException $erreur) {
        if ($erreur->getCode() === '42S02') { // « table inconnue »
            return [];
        }
        throw $erreur;
    }
    return array_column($lignes, 'passee_le', 'nom');
}

/**
 * Les migrations qui restent à passer, dans l'ordre.
 */
function migrations_en_attente(): array
{
    $passees = migrations_passees();
    return array_values(array_filter(migrations_disponibles(), fn($m) => !isset($passees[$m['nom']])));
}

/**
 * Passe une migration : chaque instruction du fichier, l'une après l'autre,
 * puis l'enregistre comme passée.
 *
 * Pas de transaction possible : MySQL valide tout seul chaque CREATE
 * ou ALTER TABLE. En cas d'erreur, on lève une exception qui dit quelle
 * instruction a échoué, pour réparer à la main (leçon n°9).
 */
function passer_migration(array $migration): void
{
    $sql = file_get_contents($migration['fichier']);
    if ($sql === false) {
        throw new RuntimeException('Lecture impossible : ' . $migration['fichier']);
    }

    foreach (decouper_sql($sql) as $numero => $instruction) {
        try {
            base()->exec($instruction);
        } catch (PDOException $erreur) {
            throw new RuntimeException(
                'Migration ' . $migration['nom'] . ', instruction n°' . ($numero + 1) . ' : ' . $erreur->getMessage()
                . "\n\n" . mb_substr($instruction, 0, 500)
            );
        }
    }

    // INSERT IGNORE : les deux premières migrations s'enregistraient déjà elles-mêmes
    base()->prepare('INSERT IGNORE INTO migrations (nom) VALUES (?)')->execute([$migration['nom']]);
}

/**
 * Découpe un fichier SQL en instructions, aux points-virgules.
 * Un point-virgule dans un texte ('…;…') ou dans un commentaire ne coupe pas :
 * on parcourt le texte caractère par caractère en suivant où l'on se trouve.
 */
function decouper_sql(string $sql): array
{
    $instructions = [];
    $courante = '';
    $longueur = strlen($sql); // parcours en octets : les délimiteurs SQL sont tous en ASCII
    $guillemet = null;        // ', " ou ` quand on est dans un texte ou un nom

    for ($i = 0; $i < $longueur; $i++) {
        $c = $sql[$i];
        $suivant = $sql[$i + 1] ?? '';

        if ($guillemet !== null) {
            $courante .= $c;
            if ($c === '\\' && $guillemet !== '`') {
                $courante .= $suivant; // caractère échappé : \' ne ferme pas le texte
                $i++;
            } elseif ($c === $guillemet) {
                $guillemet = null;
            }
            continue;
        }

        // Commentaire « -- … » ou « # … » jusqu'à la fin de la ligne
        if (($c === '-' && $suivant === '-') || $c === '#') {
            $fin = strpos($sql, "\n", $i);
            $i = $fin === false ? $longueur : $fin;
            $courante .= "\n";
            continue;
        }
        // Commentaire « /* … */ »
        if ($c === '/' && $suivant === '*') {
            $fin = strpos($sql, '*/', $i + 2);
            $i = $fin === false ? $longueur : $fin + 1;
            continue;
        }

        if ($c === "'" || $c === '"' || $c === '`') {
            $guillemet = $c;
        }

        if ($c === ';') {
            if (trim($courante) !== '') {
                $instructions[] = trim($courante);
            }
            $courante = '';
            continue;
        }

        $courante .= $c;
    }

    if (trim($courante) !== '') {
        $instructions[] = trim($courante);
    }
    return $instructions;
}
