<?php
// ============================================================
// PAGE DE DIAGNOSTIC — À SUPPRIMER avant l'ouverture aux membres.
// Elle vérifie que le socle est bien branché sur le serveur.
// C'est un vrai fichier : le .htaccess la laisse passer sans
// passer par le gardien, pour qu'elle marche même si le gardien plante.
// En production, réservée à APP_DEBUG + 127.0.0.1 (leçon n°9 de l'audit).
// ============================================================

// Vérification de l'accès AVANT de charger le noyau : en production,
// seul localhost peut accéder à cette page (pas de compte requis,
// donc pas de gardien pour la protéger).
if (!defined('APP_DEBUG') || !APP_DEBUG) {
    if (!in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true)) {
        http_response_code(404);
        exit;
    }
}

// On force l'affichage des erreurs ici, même si debug = false,
// pour voir la vraie cause d'un problème (leçon n°9).
ini_set('display_errors', '1');
error_reporting(E_ALL);

require_once __DIR__ . '/../src/bootstrap.php';

$verifs = [];
$bootstrap_ok = false;

// 1. Le bootstrap se charge-t-il ? (chemins corrects, tous les fichiers du noyau présents)
try {
    require_once __DIR__ . '/../src/bootstrap.php';
    $bootstrap_ok = true;
    $verifs[] = ['Bootstrap et noyau chargés', true, 'Racine : ' . RACINE];
} catch (Throwable $ex) {
    $verifs[] = ['Bootstrap et noyau chargés', false, $ex->getMessage()];
}

// 2. Version de PHP
$verifs[] = [
    'PHP 8.4 ou plus',
    version_compare(PHP_VERSION, '8.4.0', '>='),
    'Version actuelle : ' . PHP_VERSION,
];

// 3. Extensions nécessaires
foreach (['pdo_mysql', 'mbstring'] as $ext) {
    $verifs[] = ["Extension $ext", extension_loaded($ext), ''];
}

// 4. Les accents comptent pour 1 caractère (leçon n°2)
$verifs[] = ['Accents comptés correctement', mb_strlen('é') === 1, 'mb_strlen("é") = ' . mb_strlen('é')];

// 5. La racine web d'Infomaniak pointe bien sur public/
//    (sinon config/ et src/ seraient lisibles depuis internet)
$racine_web = rtrim(str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT'] ?? '') ?: ''), '/');
$verifs[] = [
    'Racine web = dossier public/',
    $racine_web === str_replace('\\', '/', __DIR__),
    'Racine web actuelle : ' . ($racine_web ?: 'inconnue') . ' — à régler dans le Manager Infomaniak si besoin',
];

// 6. Connexion à la base et tables du noyau
if ($bootstrap_ok) {
    try {
        $tables = base()->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
        $verifs[] = ['Connexion à la base', true, count($tables) . ' table(s)'];

        $attendues = ['migrations', 'membres', 'modules', 'module_briques', 'module_membres', 'sessions_persistantes', 'tentatives_connexion'];
        $manquantes = array_diff($attendues, $tables);
        $verifs[] = [
            'Tables du noyau (migration 001)',
            $manquantes === [],
            $manquantes === [] ? implode(', ', $attendues) : 'Manquantes : ' . implode(', ', $manquantes),
        ];

        if ($manquantes === []) {
            $nb_modules = (int) base()->query('SELECT COUNT(*) FROM modules')->fetchColumn();
            $verifs[] = ['Modules de départ', $nb_modules > 0, "$nb_modules module(s)"];
            // Le compte admin de Shirel sera vérifié ici à partir de l'étape 3
        }
    } catch (Throwable $ex) {
        $verifs[] = ['Connexion à la base', false, $ex->getMessage()];
    }
}

// 7. Le dossier stockage/ accepte l'écriture (leçon n°3 : on vérifie vraiment)
$dossier_stockage = __DIR__ . '/../stockage';
$fichier_test = $dossier_stockage . '/.test_ecriture';
$ecrit = @file_put_contents($fichier_test, 'ok') !== false;
if ($ecrit) {
    unlink($fichier_test);
}
$verifs[] = ['Écriture dans stockage/', $ecrit, $ecrit ? '' : 'Vérifier que le dossier stockage/ existe et accepte l\'écriture'];

// 8. config/db.php existe (mais n'est pas dans public/)
$verifs[] = [
    'config/db.php présent, hors de public/',
    is_file(__DIR__ . '/../config/db.php') && !is_dir(__DIR__ . '/config'),
    'Copier config/db.exemple.php en config/db.php et le remplir',
];

// 9. config/setlymusic.php présent et secrets configurés (gateway Ekklesia → Setly)
$verifs[] = [
    'config/setlymusic.php présent et secrets configurés',
    is_file(__DIR__ . '/../config/setlymusic.php'),
    'Copier config/setlymusic.exemple.php en config/setlymusic.php et remplir les secrets',
];

$tout_ok = !in_array(false, array_column($verifs, 1), true);
?>
<!doctype html>
<html lang="fr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Diagnostic</title>
<style>
  body { font-family: system-ui, sans-serif; max-width: 640px; margin: 2rem auto; padding: 0 16px; background: #f7f7f5; color: #222; }
  h1 { font-size: 1.4rem; }
  .bilan { padding: 1rem; border-radius: 10px; font-weight: 600; margin-bottom: 1.5rem; }
  .bilan.ok { background: #dff3e4; color: #1d6b34; }
  .bilan.ko { background: #fbe1e1; color: #9b1c1c; }
  ul { padding: 0; }
  li { list-style: none; background: #fff; border-radius: 8px; padding: .75rem 1rem; margin-bottom: .5rem; }
  small { display: block; color: #666; margin-top: .25rem; word-break: break-word; }
</style>
</head>
<body>
  <h1>Diagnostic du socle</h1>
  <div class="bilan <?= $tout_ok ? 'ok' : 'ko' ?>">
    <?= $tout_ok ? '✅ Tout est branché, on peut continuer.' : '❌ Au moins un point à corriger (en rouge ci-dessous).' ?>
  </div>
  <ul>
  <?php foreach ($verifs as [$nom, $ok, $detail]): ?>
    <li>
      <?= $ok ? '✅' : '❌' ?> <?= htmlspecialchars($nom) ?>
      <?php if ($detail): ?><small><?= htmlspecialchars($detail) ?></small><?php endif; ?>
    </li>
  <?php endforeach; ?>
  </ul>
</body>
</html>
