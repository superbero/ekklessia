<?php
// ============================================================
// LAYOUT D'EKKLESIA : en-tête, menu, pied de page autour de chaque page.
// Appelé uniquement par afficher_page() / afficher_page_brique().
// Variables : $titre, $contenu (HTML déjà prêt), $membre, $module (ou null), $menu,
//             $messages (messages flash à afficher une fois)
//
// Un seul menu dans le HTML (<nav class="menu">) :
//   - sur ordinateur, c'est la colonne de gauche ;
//   - sur téléphone, il est caché et s'ouvre en panneau avec le bouton « Modules ».
// ============================================================

$titre_onglet = $module ? $titre . ' · ' . $module['nom'] : $titre;

/** Un lien du menu (fonction locale pour ne pas répéter le HTML 4 fois). */
$lien_menu = function (array $lien): string {
    $badge = '';
    if (!empty($lien['notifications']) && (int) $lien['notifications'] > 0) {
        $badge = '<span class="badge-notif">' . e((int) $lien['notifications']) . '</span>';
    }
    return '<li><a href="' . e($lien['url']) . '"' . ($lien['actif'] ? ' class="actif" aria-current="page"' : '') . '>'
         . icone($lien['icone']) . '<span>' . e($lien['titre']) . '</span>' . $badge . '</a></li>';
};
?>
<!doctype html>
<html lang="fr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="robots" content="noindex, nofollow">
<title><?= e($titre_onglet) ?> · <?= e(APP_NOM) ?></title>
<link rel="stylesheet" href="<?= e(asset('css/ekklesia.css')) ?>">
<link rel="stylesheet" href="<?= e(asset('css/site.css')) ?>">
<link rel="icon" type="image/png" href="<?= e(asset('img/flamme.png')) ?>">
</head>
<body class="ekklesia">

<header class="entete">
  <a class="marque" href="/tableau-de-bord">
    <img src="<?= e(asset('img/flamme.png')) ?>" alt="">
    <span><?= e(APP_NOM) ?></span>
  </a>
  <?php if ($menu['mon_compte']): ?>
    <a class="pastille" href="<?= e($menu['mon_compte']['url']) ?>" title="Mon compte"><?= e(initiales($membre)) ?></a>
  <?php else: ?>
    <span class="pastille" title="<?= e($membre['prenom'] . ' ' . $membre['nom']) ?>"><?= e(initiales($membre)) ?></span>
  <?php endif; ?>
</header>

<div class="cadre">
  <nav class="menu" id="menu" aria-label="Menu principal">
    <div class="menu-tete">
      <strong>Modules</strong>
      <button type="button" class="menu-fermer" data-fermer-menu aria-label="Fermer"><?= icone('fermer') ?></button>
    </div>

    <ul class="menu-communs">
      <?php foreach ($menu['communs'] as $lien) echo $lien_menu($lien); ?>
    </ul>

    <?php if ($menu['mes_modules']): ?>
      <p class="menu-section">Mes modules</p>
      <ul><?php foreach ($menu['mes_modules'] as $lien) echo $lien_menu($lien); ?></ul>
    <?php endif; ?>
    <?php $setlyUrl = reglage('setly_url_menu'); ?>
    <?php if (!empty($setlyUrl)): ?>
      <a href="<?= e($setlyUrl) ?>" target="_blank" rel="noopener noreferrer" class="setly-lien">Setly Music ↗</a>
    <?php endif; ?>

    <?php if ($menu['autres_modules']): ?>
      <p class="menu-section">Autres modules</p>
      <ul><?php foreach ($menu['autres_modules'] as $lien) echo $lien_menu($lien); ?></ul>
    <?php endif; ?>

    <?php if ($menu['administration']): ?>
      <p class="menu-section">Gestion</p>
      <ul><?= $lien_menu($menu['administration']) ?></ul>
    <?php endif; ?>

    <div class="menu-compte">
      <ul>
        <?php if ($menu['mon_compte']) echo $lien_menu($menu['mon_compte']); ?>
        <?php /* Revenir au site public de l'église (demande de Shirel) */ ?>
        <li><a href="/"><?= icone('globe') ?><span>Site de l'église</span></a></li>
        <li>
          <form method="post" action="/deconnexion">
            <?= champ_csrf() ?>
            <button class="menu-deconnexion"><?= icone('sortie') ?><span>Se déconnecter</span></button>
          </form>
        </li>
      </ul>
    </div>
  </nav>

  <main class="contenu">
    <?php if ($module): ?>
      <div class="module-tete">
        <h1><?= e($module['nom']) ?></h1>
        <?php if ($menu['onglets']): ?>
          <nav class="onglets" aria-label="Rubriques du module">
            <?php foreach ($menu['onglets'] as $onglet): ?>
              <?php if ($onglet['externe'] ?? false): ?>
                <a href="<?= e($onglet['url']) ?>" target="_blank" rel="noopener"><?= e($onglet['titre']) ?> ↗</a>
              <?php else: ?>
                <a href="<?= e($onglet['url']) ?>"<?= $onglet['actif'] ? ' class="actif" aria-current="page"' : '' ?>><?= e($onglet['titre']) ?></a>
              <?php endif; ?>
            <?php endforeach; ?>
          </nav>
        <?php endif; ?>
      </div>
    <?php else: ?>
      <h1><?= e($titre) ?></h1>
    <?php endif; ?>

    <?php foreach ($messages as $message): ?>
      <p class="message message-<?= e($message['type']) ?>" role="status"><?= e($message['texte']) ?></p>
    <?php endforeach; ?>

    <?= $contenu /* déjà échappé par son template */ ?>

    <footer class="pied">
      Église de Réveil · Beauvais
    </footer>
  </main>
</div>

<nav class="barre-bas" aria-label="Navigation rapide">
  <?php foreach ($menu['communs'] as $lien): ?>
    <a href="<?= e($lien['url']) ?>"<?= $lien['actif'] ? ' class="actif" aria-current="page"' : '' ?>>
      <?= icone($lien['icone']) ?><span><?= e($lien['titre']) ?></span>
    </a>
  <?php endforeach; ?>
  <?php /* Le panneau contient aussi Mon compte et la déconnexion : le bouton est toujours là */ ?>
  <button type="button" data-ouvrir-menu aria-controls="menu" aria-expanded="false"<?= $module ? ' class="actif"' : '' ?>>
    <?= icone('modules') ?><span>Modules</span>
  </button>
</nav>

<div class="voile" data-fermer-menu hidden></div>
<script src="<?= e(asset('js/ekklesia.js')) ?>" defer></script>
<script src="<?= e(asset('js/site.js')) ?>" defer></script>
</body>
</html>
