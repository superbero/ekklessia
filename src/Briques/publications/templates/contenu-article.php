<?php
// L'article tel qu'il se lit : le même dans l'aperçu du module et sur le blog public.
// Variables : $article, $html (le texte déjà mis en forme et échappé)
?>
<article class="article">
  <h1><?= e($article['titre'] !== '' ? $article['titre'] : 'Sans titre') ?></h1>
  <p class="meta-article">
    <?php if ($article['publie_le']): ?>Publié le <?= e(date_longue($article['publie_le'], true)) ?><?php else: ?>Pas encore publié<?php endif; ?>
    <?php if ($article['auteur']): ?> · par <?= e($article['auteur']) ?><?php endif; ?>
  </p>
  <div class="texte-article">
    <?= $html /* échappé par publications_en_html() */ ?>
  </div>
</article>
