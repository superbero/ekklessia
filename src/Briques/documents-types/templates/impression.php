<?php
// Les pages à imprimer, sans le menu du site : une feuille A4 par page.
// En-tête « C » choisi par Shirel : nom et ville à gauche, adresse et email
// à droite, trait noir dessous. Pas de logo (décision de Shirel).
// Variables : $modele, $pages (HTML déjà échappé, un par feuille), $eglise, $retour
?>
<!doctype html>
<html lang="fr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title><?= e($modele['titre']) ?></title>
<link rel="stylesheet" href="<?= e(asset('css/documents.css')) ?>">
</head>
<body>
<div class="barre-impression">
  <a href="<?= e($retour) ?>">← Retour</a>
  <span><?= count($pages) ?> page<?= count($pages) > 1 ? 's' : '' ?></span>
  <button type="button" onclick="window.print()">Imprimer</button>
</div>

<?php foreach ($pages as $contenu): ?>
  <article class="feuille">
    <header class="entete">
      <div>
        <div class="nom-eglise"><?= e(mb_strtoupper($eglise['nom'] ?? '')) ?></div>
        <div class="ville-eglise"><?= e($eglise['ville'] ?? '') ?></div>
      </div>
      <div class="coordonnees">
        <?= e($eglise['adresse'] ?? '') ?><br>
        <?= e($eglise['code_postal_ville'] ?? '') ?><br>
        <?= e($eglise['email'] ?? '') ?>
      </div>
    </header>

    <h1><?= e($modele['titre']) ?></h1>
    <div class="texte"><?= $contenu /* déjà échappé par documents_types_en_html() */ ?></div>

    <?php if ($modele['signature']): ?>
      <footer class="signature">
        <span>Fait à <span class="a-completer"></span>, le <span class="a-completer court"></span></span>
        <span class="cadre-signature">Signature du parent</span>
      </footer>
    <?php endif; ?>
  </article>
<?php endforeach; ?>
</body>
</html>
