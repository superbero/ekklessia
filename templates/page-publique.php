<?php
// ============================================================
// PAGE PUBLIQUE : l'habillage du site de l'église, pour les visiteurs
// (accueil, qui sommes-nous, vie de l'église, blog). Repris de l'ancien
// site (docs/ancien-site/) : en-tête avec le menu, contenu, bandeau des
// dons et pied de page (adresse, email, réseaux), sur toutes les pages.
// Appelé uniquement par afficher_page_publique().
// Variables : $titre, $contenu (HTML déjà prêt), $membre (ou null), $messages,
//             $pleine_largeur (la page pose ses propres sections), $accueil (on est sur /),
//             $blog_actif (au moins un article publié : sinon pas de « Blog » dans le menu)
// ============================================================

$eglise = reglage('eglise', []);
$chemin = contexte('chemin');
$pages = [
    '/'                => 'Accueil',
    '/qui-sommes-nous' => 'Qui sommes-nous',
    '/vie-de-l-eglise' => 'Vie de l\'église',
];
if ($blog_actif) {
    $pages['/blog'] = 'Blog';
}
/** La page du menu où l'on se trouve (le blog compte aussi pour ses articles). */
$actif = fn(string $adresse): bool => $adresse === '/' ? $chemin === '/' : str_starts_with($chemin . '/', $adresse . '/');
?>
<!doctype html>
<html lang="fr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title><?= e($titre) ?> · <?= e(($eglise['nom'] ?? '') . ' ' . ($eglise['ville'] ?? '')) ?></title>
<?php if (!(reglage('site_public', [])['visible_sur_google'] ?? false)): ?>
<?php /* Tant que le site n'est pas lancé : invisible pour Google (config/app.php) */ ?>
<meta name="robots" content="noindex, nofollow">
<?php endif; ?>
<meta name="description" content="Église évangélique de Réveil à Beauvais : culte le dimanche à 10h, rencontre de prière le vendredi à 19h30. 30-32 rue Bossuet, 60000 Beauvais.">
<link rel="stylesheet" href="<?= e(asset('css/site.css')) ?>">
<link rel="icon" type="image/png" href="<?= e(asset('img/flamme.png')) ?>">
</head>
<body>
<header class="entete-site">
  <div class="wrap bar">
    <a class="brand" href="/"><img src="<?= e(asset('img/flamme.png')) ?>" alt="">
      <span>Église <em>de Réveil</em><br><?= e($eglise['ville'] ?? '') ?></span></a>
    <?php /* Bouton « Menu » : visible seulement sur téléphone et tablette (site.js) */ ?>
    <button class="menu-btn" id="menu-btn" aria-expanded="false" aria-controls="menu">Menu</button>
    <nav id="menu">
      <ul>
        <?php foreach ($pages as $adresse => $nom): ?>
          <li><a href="<?= e($adresse) ?>"<?= $actif($adresse) ? ' class="actif" aria-current="page"' : '' ?>><?= e($nom) ?></a></li>
        <?php endforeach; ?>
        <li><a class="btn btn-entree" href="<?= $membre ? '/tableau-de-bord' : '/connexion' ?>"><?= $membre ? 'Mon espace' : 'Accéder à ' . e(APP_NOM) ?></a></li>
      </ul>
    </nav>
  </div>
</header>

<main>
  <?php if ($messages): ?>
    <div class="wrap">
      <?php foreach ($messages as $message): ?>
        <p class="message message-<?= e($message['type']) ?>" role="status"><?= e($message['texte']) ?></p>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>

  <?php if ($pleine_largeur): ?>
    <?= $contenu /* déjà échappé par son template */ ?>
  <?php else: ?>
    <div class="wrap page-simple"><?= $contenu /* déjà échappé par son template */ ?></div>
  <?php endif; ?>

  <?php /* Les dons, en bas de toutes les pages (décision de Shirel) */ ?>
  <?php afficher('public/sections/dons'); ?>
</main>

<footer class="pied-site">
  <div class="wrap">
    <div>
      <strong><?= e(($eglise['nom'] ?? '') . ' ' . ($eglise['ville'] ?? '')) ?></strong><br>
      <?= e(($eglise['adresse'] ?? '') . ', ' . ($eglise['code_postal_ville'] ?? '')) ?><br>
      <a href="mailto:<?= e($eglise['email'] ?? '') ?>"><?= e($eglise['email'] ?? '') ?></a>
    </div>
    <div class="pied-liens">
      <a href="https://www.instagram.com/eglisedereveil/" target="_blank" rel="noopener">Instagram</a>
      <a href="https://www.facebook.com/share/1MBtNjvK6z/" target="_blank" rel="noopener">Facebook</a>
      <a href="/#venir">Nous trouver</a>
      <a href="/mentions-legales">Mentions légales</a>
      <a href="/confidentialite">Confidentialité</a>
      <span>© <?= date('Y') ?></span>
    </div>
  </div>
</footer>

<script src="<?= e(asset('js/site.js')) ?>" defer></script>
</body>
</html>
