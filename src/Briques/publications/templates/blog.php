<?php
// Le blog public.
// Variables : $articles
?>
<h1>Blog</h1>
<?php afficher_brique('newsletter-formulaire', ['retour' => '/blog']); ?>
<?php if (!$articles): ?>
  <p class="discret">Aucun article pour l'instant.</p>
<?php endif; ?>
<?php foreach ($articles as $a): ?>
  <article class="carte resume-article">
    <h2><a href="/blog/<?= e($a['slug']) ?>"><?= e($a['titre']) ?></a></h2>
    <p class="meta-article"><?= e(date_longue($a['publie_le'], true)) ?><?= $a['auteur'] ? ' · ' . e($a['auteur']) : '' ?></p>
    <p><?= e(publications_extrait($a['texte'])) ?></p>
    <p><a href="/blog/<?= e($a['slug']) ?>">Lire la suite</a></p>
  </article>
<?php endforeach; ?>
