<?php
declare(strict_types=1);

// Le blog public : les articles publiés, les plus récents d'abord. Sans compte.

$articles = publications_du_blog();

// Pas encore d'article : le blog est caché (pas de lien dans le menu, décision
// de Shirel) ; quelqu'un qui tape l'adresse arrive sur l'accueil.
if ($articles === []) {
    rediriger('/');
}

afficher_page_publique('Blog', chemin_template_brique('blog'), [
    'articles' => $articles,
]);
