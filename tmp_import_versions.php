<?php
require "/var/www/ekklesia/src/bootstrap.php";
$pdo = base();
$pdo->beginTransaction();
try {
    $mappingVersions = [];
    $stats = ["versions"=>0, "version_chants"=>0, "accords"=>0, "pieces"=>0];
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
                    if ($tableActuelle === "versions_chant" && count($valeurs) >= 3) {
                        $ancienVersionId = (int) $valeurs[0];
                        $ancienChantId = (int) $valeurs[1];
                        $nom = trim($valeurs[2], "'");
                        $tonalite = isset($valeurs[3]) ? trim($valeurs[3], "'") : null;
                        $req = $pdo->prepare("SELECT id FROM chants WHERE setly_chant_id = ?");
                        $req->execute([(string) $ancienChantId]);
                        $chantEkklesiaId = (int) $req->fetchColumn();
                        if ($chantEkklesiaId === 0) continue;
                        $pdo->prepare("INSERT INTO versions_chant (chant_id, nom, tonalite) VALUES (?, ?, ?)")
                            ->execute([$chantEkklesiaId, $nom, $tonalite]);
                        $nouvelVersionId = (int) $pdo->lastInsertId();
                        $mappingVersions[$ancienVersionId] = $nouvelVersionId;
                        $stats["versions"]++;
                    }
                    if ($tableActuelle === "version_chants" && count($valeurs) >= 2) {
                        $ancienVersionId = (int) $valeurs[0];
                        $ancienChantId = (int) $valeurs[1];
                        $nouvelVersionId = $mappingVersions[$ancienVersionId] ?? null;
                        if ($nouvelVersionId === null) continue;
                        $req = $pdo->prepare("SELECT id FROM chants WHERE setly_chant_id = ?");
                        $req->execute([(string) $ancienChantId]);
                        $chantEkklesiaId = (int) $req->fetchColumn();
                        if ($chantEkklesiaId === 0) continue;
                        $pdo->prepare("INSERT IGNORE INTO version_chants (version_id, chant_id) VALUES (?, ?)")
                            ->execute([$nouvelVersionId, $chantEkklesiaId]);
                        $stats["version_chants"]++;
                    }
                    if ($tableActuelle === "accords_version" && count($valeurs) >= 4) {
                        $ancienVersionId = (int) $valeurs[0];
                        $ligneIndex = (int) $valeurs[1];
                        $position = (int) $valeurs[2];
                        $accord = trim($valeurs[3], "'");
                        $nouvelVersionId = $mappingVersions[$ancienVersionId] ?? null;
                        if ($nouvelVersionId === null) continue;
                        $pdo->prepare("INSERT IGNORE INTO accords_version (version_id, ligne_index, position, accord) VALUES (?, ?, ?, ?)")
                            ->execute([$nouvelVersionId, $ligneIndex, $position, $accord]);
                        $stats["accords"]++;
                    }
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
    echo "Import terminé: versions=" . $stats["versions"] . ", version_chants=" . $stats["version_chants"] . ", accords=" . $stats["accords"] . ", pieces=" . $stats["pieces"] . "\n";
} catch (Throwable $e) {
    $pdo->rollBack();
    echo "Erreur: " . $e->getMessage() . "\n";
}