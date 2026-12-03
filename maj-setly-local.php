<?php
declare(strict_types=1);

// Usage en ligne de commande : php maj-setly-local.php
// À exécuter depuis la racine du projet eglisedereveil-dev, puis à supprimer.

$racine = __DIR__;
$menuPath = $racine . '/src/Noyau/menu.php';
$bootstrapPath = $racine . '/src/bootstrap.php';

if (!is_file($menuPath)) {
    fwrite(STDERR, "Erreur : fichier introuvable -> $menuPath\n");
    exit(1);
}

$contenu = file_get_contents($menuPath);
if ($contenu === false) {
    fwrite(STDERR, "Erreur : impossible de lire $menuPath\n");
    exit(1);
}

$ancienBloc = <<<'PHP'
        // Une brique « lien » ('lien_externe' dans sa fiche) : l'onglet mène à un autre
        // site, ouvert dans un nouvel onglet du navigateur (Ekklesia reste ouvert)
        $externe = $fiche['lien_externe'] ?? null;
        $onglets[] = [
            'titre'   => $fiche['nom'],
            'url'     => $externe ?? url_module($module['slug'], $code),
            'actif'   => $code === $brique_active,
            'externe' => $externe !== null,
        ];
PHP;

$nouveauBloc = <<<'PHP'
        // Une brique « lien » ('lien_externe' dans sa fiche) : l'onglet mène à un autre
        // site, ouvert dans un nouvel onglet du navigateur (Ekklesia reste ouvert)
        $externe_brut = $fiche['lien_externe'] ?? null;
        $externe = (is_string($externe_brut) && trim($externe_brut) !== '') ? trim($externe_brut) : null;
        $onglets[] = [
            'titre'   => $fiche['nom'],
            'url'     => $externe ?? url_module($module['slug'], $code),
            'actif'   => $code === $brique_active,
            'externe' => $externe !== null,
        ];
PHP;

if (str_contains($contenu, $nouveauBloc)) {
    echo "Info : src/Noyau/menu.php contient déjà la vérification de chaîne non vide.\n";
} elseif (str_contains($contenu, $ancienBloc)) {
    $sauvegarde = $menuPath . '.bak';
    copy($menuPath, $sauvegarde);
    $misAJour = str_replace($ancienBloc, $nouveauBloc, $contenu, $count);
    if ($count !== 1 || file_put_contents($menuPath, $misAJour) === false) {
        fwrite(STDERR, "Erreur : échec de l'écriture de $menuPath\n");
        exit(1);
    }
    echo "OK : src/Noyau/menu.php mis à jour (sauvegarde : src/Noyau/menu.php.bak).\n";
} else {
    fwrite(STDERR, "Attention : le bloc attendu dans src/Noyau/menu.php n'a pas été trouvé.\n");
    exit(1);
}

// Mise à jour du réglage setly_adresse vers http://localhost:9000 si bootstrap disponible
if (is_file($bootstrapPath)) {
    require_once $bootstrapPath;
    if (function_exists('base')) {
        $pdo = base();
        $urlLocale = 'http://localhost:9000';

        // Détection souple des tables de réglages éventuelles
        $tables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
        if (in_array('reglages', $tables, true)) {
            $stmt = $pdo->prepare("UPDATE reglages SET valeur = :val WHERE cle = 'setly_adresse'");
            $stmt->execute(['val' => $urlLocale]);
            echo "OK : réglage setly_adresse -> $urlLocale (lignes modifiées : " . $stmt->rowCount() . ").\n";
        } else {
            echo "Info : table 'reglages' non trouvée, vérifiez le nom de la table de réglages en base.\n";
        }
    }
}
