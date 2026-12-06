<?php
declare(strict_types=1);

function import_setly_chants_erreur(int $code, string $message): never
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['erreur' => $message], JSON_UNESCAPED_UNICODE);
    exit;
}

if (!isset($membre) || !est_admin($membre)) {
    import_setly_chants_erreur(403, 'Accès réservé aux administrateurs.');
}

$config = sso_setlymusic_config();
$sso_secret = (string) ($config['sso_secret'] ?? '');
$communaute_code = (string) ($config['communaute_code'] ?? '');

if ($sso_secret === '' || str_starts_with($sso_secret, 'CHANGER')) {
    import_setly_chants_erreur(500, 'Configuration Setly manquante.');
}

$configSetly = sso_setlymusic_config();
$urlBase = rtrim((string) ($configSetly['url_base'] ?? ''), '/');

$importInstructions = [
    'etape1' => 'Depuis le conteneur Setly : mysqldump -u setly -pchangeme --no-tablespaces setly chants tags chant_tags > /tmp/setly_chants_dump.sql',
    'etape2' => 'docker cp /tmp/setly_chants_dump.sql eglisedereveil-dev-php-1:/tmp/',
    'etape3' => 'Lancer ce script d\'import pour mapper les IDs vers Ekklesia',
];

$dumpFile = '/tmp/setly_chants_dump.sql';
$dumpReady = is_file($dumpFile);

if (!$dumpReady) {
    afficher_page('Import chants Setly', 'admin/import-setly-chants', [
        'membre' => $membre,
        'instructions' => $importInstructions,
        'dumpReady' => false,
    ]);
    return;
}

$pdo = base();
$pdo->beginTransaction();

try {
    $mappingChants = [];
    $mappingTags = [];

    $contenu = file_get_contents($dumpFile);
    $lignes = explode("\n", $contenu);

    $tableActuelle = null;

    foreach ($lignes as $ligne) {
        if (preg_match("/---\s*\n-- Table structure for table `(\w+)`/", $ligne, $m)) {
            $tableActuelle = $m[1];
            continue;
        }

        if (preg_match("/^INSERT INTO `(\w+)` VALUES /", $ligne, $m)) {
            $tableActuelle = $m[1];
            $jsonMatch = [];
            if (preg_match("/VALUES\s+(.+);$/s", $ligne, $jsonMatch)) {
                $valuesStr = $jsonMatch[1];
                $tuples = preg_split("/\),\s*\(/", trim($valuesStr, "();\n\r "));

                foreach ($tuples as $tuple) {
                    $tuple = trim($tuple, "()");
                    if ($tuple === '') continue;

                    $valeurs = [];
                    $enChaine = false;
                    $courant = '';
                    $longueur = strlen($tuple);
                    for ($i = 0; $i < $longueur; $i++) {
                        $car = $tuple[$i];
                        if ($car === "'" && ($i === 0 || $tuple[$i - 1] !== '\\')) {
                            $enChaine = !$enChaine;
                            $courant .= $car;
                        } elseif ($car === ',' && !$enChaine) {
                            $valeurs[] = trim($courant);
                            $courant = '';
                        } else {
                            $courant .= $car;
                        }
                    }
                    $valeurs[] = trim($courant);

                    if ($tableActuelle === 'chants' && count($valeurs) >= 3) {
                        $ancienId = (int) $valeurs[0];
                        $titre = trim($valeurs[2], "'");
                        $auteur = isset($valeurs[3]) ? trim($valeurs[3], "'") : null;
                        $tonalite = isset($valeurs[5]) ? trim($valeurs[5], "'") : null;
                        $statut = isset($valeurs[6]) ? trim($valeurs[6], "'") : 'valide';

                        $module = module_par_slug((string) reglage('service_louange', ''));
                        if ($module === null) {
                            throw new Exception("Module Louage introuvable dans Ekklesia");
                        }

                        $moduleId = (int) $module['id'];

                        $pdo->prepare(
                            'INSERT IGNORE INTO chants (module_id, titre, auteur, tonalite_originale, statut, setly_chant_id) VALUES (?, ?, ?, ?, ?, ?)'
                        )->execute([
                            $moduleId,
                            $titre,
                            $auteur,
                            $tonalite,
                            $statut,
                            (string) $ancienId,
                        ]);

                        $nouvelId = (int) $pdo->lastInsertId();
                        if ($nouvelId === 0) {
                            $req = $pdo->prepare('SELECT id FROM chants WHERE module_id = ? AND setly_chant_id = ?');
                            $req->execute([$moduleId, (string) $ancienId]);
                            $nouvelId = (int) $req->fetchColumn();
                        }
                        $mappingChants[$ancienId] = $nouvelId;
                    }

                    if ($tableActuelle === 'tags' && count($valeurs) >= 2) {
                        $ancienId = (int) $valeurs[0];
                        $nom = trim($valeurs[2], "'");

                        $pdo->prepare('INSERT IGNORE INTO tags (nom) VALUES (?)')->execute([$nom]);

                        $req = $pdo->prepare('SELECT id FROM tags WHERE nom = ?');
                        $req->execute([$nom]);
                        $nouvelId = (int) $req->fetchColumn();
                        $mappingTags[$ancienId] = $nouvelId;
                    }

                    if ($tableActuelle === 'chant_tags' && count($valeurs) >= 2) {
                        $ancienChantId = (int) $valeurs[0];
                        $ancienTagId = (int) $valeurs[1];

                        $nouvelChantId = $mappingChants[$ancienChantId] ?? null;
                        $nouvelTagId = $mappingTags[$ancienTagId] ?? null;

                        if ($nouvelChantId !== null && $nouvelTagId !== null) {
                            $pdo->prepare('INSERT IGNORE INTO chant_tags (chant_id, tag_id) VALUES (?, ?)')
                                ->execute([$nouvelChantId, $nouvelTagId]);
                        }
                    }
                }
            }
        }
    }

    $pdo->commit();

    $nbChants = count($mappingChants);
    $nbTags = count($mappingTags);

    afficher_page('Import chants Setly', 'admin/import-setly-chants', [
        'membre' => $membre,
        'instructions' => $importInstructions,
        'dumpReady' => true,
        'importReussi' => true,
        'nbChants' => $nbChants,
        'nbTags' => $nbTags,
        'mappingChants' => $mappingChants,
    ]);

} catch (Throwable $e) {
    $pdo->rollBack();
    import_setly_chants_erreur(500, 'Erreur lors de l\'import : ' . $e->getMessage());
}