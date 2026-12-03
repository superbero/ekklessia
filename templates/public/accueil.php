<?php
// ============================================================
// L'accueil du site public : le logo et le verset du jour, les prochains
// rendez-vous, le dernier article du blog et « Nous trouver ».
// Chaque section est un fichier de templates/public/sections/ (partagé
// entre les pages). Le bandeau des dons est ajouté par page-publique.php.
// Variables : $verset (reference, texte), $evenements, $article (ou null),
//             $newsletter (formulaire d'inscription, HTML déjà échappé, ou null)
// ============================================================

$fond = alternance_fonds();
?>
<section id="accueil" class="hero">
  <div class="wrap">
    <div>
      <img class="hero-logo" src="<?= e(asset('img/logo-eglise.png')) ?>" alt="Église de Réveil Beauvais" width="720" height="308">
      <h1>Église évangélique à Beauvais</h1>
      <p class="welcome">Bienvenue chez toi !</p>
      <div class="cta">
        <a class="btn btn-main" href="#evenements">Nos rendez-vous</a>
        <a class="btn btn-ghost" href="/vie-de-l-eglise">Vie de l'église</a>
        <a class="btn btn-ghost" href="#venir">Nous trouver</a>
      </div>
    </div>
    <div class="verse">
      <p class="verse-titre">Verset du jour</p>
      <blockquote>« <?= e($verset['texte']) ?> »</blockquote>
      <cite><?= e($verset['reference']) ?></cite>
    </div>
  </div>
</section>

<?php afficher('public/sections/rendez-vous', ['classe' => $fond(), 'evenements' => $evenements]); ?>
<?php if ($article): ?>
  <?php afficher('public/sections/blog', ['classe' => $fond(), 'article' => $article, 'newsletter' => $newsletter]); ?>
<?php endif; ?>
<?php afficher('public/sections/nous-trouver', ['classe' => $fond()]); ?>
