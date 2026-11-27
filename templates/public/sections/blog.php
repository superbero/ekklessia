<?php
// Section « Le dernier article du blog » du site public (partagée : voir templates/public/*.php).
// Variables : $classe, $article (titre, adresse, date, extrait, auteur),
//             $newsletter (formulaire d'inscription, HTML déjà échappé, ou null)
?>
<section id="blog" class="<?= e($classe) ?>">
  <div class="wrap">
    <p class="eyebrow">Le blog</p>
    <h2>Dernières nouvelles</h2>
    <article class="dernier-article">
      <h3><a href="<?= e($article['adresse']) ?>"><?= e($article['titre']) ?></a></h3>
      <p class="meta-article"><?= e(ucfirst(date_longue($article['date'], true))) ?><?= $article['auteur'] ? ' · ' . e($article['auteur']) : '' ?></p>
      <p><?= e($article['extrait']) ?></p>
      <a class="btn btn-main" href="<?= e($article['adresse']) ?>">Lire l'article</a>
    </article>
    <p class="autres-articles"><a href="/blog">Voir les autres articles</a></p>
    <?php if ($newsletter): ?><?= $newsletter /* déjà échappé par son template */ ?><?php endif; ?>
  </div>
</section>
