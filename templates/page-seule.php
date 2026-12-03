<?php
// ============================================================
// PAGE SEULE : cadre centré, sans menu.
// Pour la connexion, l'inscription, les erreurs, le compte en attente.
// Appelé uniquement par afficher_page_seule().
// Variables : $titre, $contenu (HTML déjà prêt), $messages (messages flash)
// ============================================================
?>
<!doctype html>
<html lang="fr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="robots" content="noindex, nofollow">
<title><?= e($titre) ?> · <?= e(APP_NOM) ?></title>
<link rel="stylesheet" href="<?= e(asset('css/ekklesia.css')) ?>">
<link rel="icon" type="image/png" href="<?= e(asset('img/flamme.png')) ?>">
</head>
<body class="page-seule">
  <main class="carte-seule">
    <p class="marque"><img src="<?= e(asset('img/flamme.png')) ?>" alt=""> <span><?= e(APP_NOM) ?></span></p>
    <h1><?= e($titre) ?></h1>
    <?php foreach ($messages as $message): ?>
      <p class="message message-<?= e($message['type']) ?>" role="status"><?= e($message['texte']) ?></p>
    <?php endforeach; ?>
    <?= $contenu /* déjà échappé par son template */ ?>
  </main>
</body>
</html>
