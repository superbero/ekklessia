<?php
require "/var/www/ekklesia/src/bootstrap.php";
$pdo = base();
$pdo->beginTransaction();
try {
    $mappingVersions = [];
    $stats = ["versions"=>0, "accords"=>0, "pieces"=>0];

    $contenu = file_get_contents("/tmp/setly_versions_dump.sql");
    $lignes = explode("\n", $contenu);
    $tableActuelle = null;

    foreach ($lignes as $ligne) {
        if (preg_match("/---\s*\n-- Table structure for table `(\w+)`/", $ligne, $m)) {
            $tableActuelle = $m[1];
            continue;
        }
        if (preg_match("/^INSERT INTO `(\w+)` VALUES /", $ligne, $m)) {
            $tableActuelle = $m[1];
            if (preg_match("/VALUES\s+(.+);$/s", $ligne, $jsonMatch)) {
                $valuesStr = $jsonMatch[1];
                $tuples = preg_split("/\),\s*\(/", trim($valuesStr, "();\n\r "));
                foreach ($tuples as $tuple) {
                    $tuple = trim($tuple, "()");
                    if ($tuple === "") continue;
                    $valeurs = [];
                    $enChaine = false;
                    $courant = "";
                    $longueur = strlen($tuple);
                    for ($i = 0; $i < $longueur; $i++) {
                        $car = $tuple[$i];
                        if ($car === "'" && ($i === 0 || $tuple[$i-1] !== "\\")) {
                            $enChaine = !$enChaine;
                            $courant .= $car;
                        } elseif ($car === "," && !$enChaine) {
                            $valeurs[] = trim($courant);
                            $courant = "";
                        } else {
                            $courant .= $car;
                        }
                    }
                    $valeurs[] = trim($courant);

                    // versions_chant : id, nom, paroles, tonalite_originale, par_defaut, ordre, supprimee, created_at, chart_type, chart_text
                    if ($tableActuelle === "versions_chant" && count($valeurs) >= 9) {
                        $ancienVersionId = (int) $valeurs[0];
                        $nom = trim($valeurs[1], "'");
                        $paroles = isset($valeurs[2]) ? trim($valeurs[2], "'") : null;
                        $tonalite = isset($valeurs[3]) ? trim($valeurs[3], "'") : null;
                        $ordre = isset($valeurs[5]) ? (int) $valeurs[5] : 0;
                        $supprimee = isset($valeurs[6]) ? (int) $valeurs[6] : 0;
                        $chartType = isset($valeurs[8]) ? trim($valeurs[8], "'") : "structured";
                        $chartText = isset($valeurs[9]) ? trim($valeurs[9], "'") : ($paroles ? $paroles : null);

                        $pdo->prepare("INSERT INTO versions_chant (chant_id, nom, tonalite, ordre, supprimee, chart_type, chart_text) VALUES (NULL, ?, ?, ?, ?, ?, ?)")
                            ->execute([$nom, $tonalite, $ordre, $supprimee, $chartType, $chartText]);
                        $nouvelVersionId = (int) $pdo->lastInsertId();
                        $mappingVersions[$ancienVersionId] = $nouvelVersionId;
                        $stats["versions"]++;
                    }

                    // accords_version : id, version_id, ligne_index, position, accord
                    if ($tableActuelle === "accords_version" && count($valeurs) >= 4) {
                        $ancienVersionId = (int) $valeurs[0];
                        $nouvelVersionId = $mappingVersions[$ancienVersionId] ?? null;
                        if ($nouvelVersionId === null) continue;
                        $ligneIndex = (int) $valeurs[1];
                        $position = (int) $valeurs[2];
                        $accord = trim($valeurs[3], "'");
                        $pdo->prepare("INSERT IGNORE INTO accords_version (version_id, ligne_index, position, accord) VALUES (?, ?, ?, ?)")
                            ->execute([$nouvelVersionId, $ligneIndex, $position, $accord]);
                        $stats["accords"]++;
                    }

                    // pieces_jointes : id, chant_id, version_id, nom, type, url, chemin, ordre, created_at
                    if ($tableActuelle === "pieces_jointes" && count($valeurs) >= 3) {
                        $ancienChantId = (int) $valeurs[0];
                        $req = $pdo->prepare("SELECT id FROM chants WHERE setly_chant_id = ?");
                        $req->execute([(string) $ancienChantId]);
                        $chantEkklesiaId = (int) $req->fetchColumn();
                        if ($chantEkklesiaId === 0) continue;
                        $nom = trim($valeurs[2], "'");
                        $pdo->prepare("INSERT INTO pieces_jointes (chant_id, nom, type) VALUES (?, ?, 'lien')")
                            ->execute([$chantEkklesiaId, $nom]);
                        $stats["pieces"]++;
                    }
                }
            }
        }
    }
    $pdo->commit();
    echo "Import terminé: versions=" . $stats["versions"] . ", accords=" . $stats["accords"] . ", pieces=" . $stats["pieces"] . "\n";
    echo "Mapping versions (échantillon): " . json_encode(array_slice($mappingVersions, 0, 5)) . "\n";
} catch (Throwable $e) {
    $pdo->rollBack();
    echo "Erreur: " . $e->getMessage() . "\n";
}