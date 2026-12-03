<?php
declare(strict_types=1);

// Un article du blog : /blog/{adresse}. Seuls les articles publiés existent ici.

$article = publications_par_adresse((string) $parametre);
if ($article === null) {
    page_erreur(404);
}

afficher_page_publique($article['titre'], chemin_template_brique('blog-article'), [
    'article' => $article,
    'html'    => publications_en_html($article),
]);
