<?php
// Un article du blog public.
// Variables : $article, $html
?>
<p><a class="bouton-lien" href="/blog">‹ Tous les articles</a></p>
<div class="carte">
  <?php afficher_brique('contenu-article', ['article' => $article, 'html' => $html]); ?>
</div>
