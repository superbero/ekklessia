<?php
// ============================================================
// Brique Publications : les articles du blog de l'église.
//
// Seulement dans le module qui écrit le blog (Média, réglage
// 'service_publications' de config/app.php). Tous ses membres écrivent ;
// seul le responsable du module publie (décision de Shirel).
//
// Un article passe par trois états :
//   brouillon   l'auteur l'écrit, personne d'autre ne le voit ;
//   en_attente  envoyé au responsable (compteur « À publier ») ;
//   publie      en ligne sur le blog public.
//
//   /m/media/publications             la liste (à publier, mes articles, publiés)
//   /m/media/publications/ecrire      écrire ou modifier (?id=…)
//   /m/media/publications/article     l'aperçu, avec Envoyer / Publier / Retirer…
//   /m/media/publications/image       recevoir une image insérée dans le texte
//   /blog, /blog/{adresse}            le blog public, sans compte
//   /blog/image?id=…                  une image d'article (publique si l'article est publié)
//   /newsletter                       s'inscrire à la newsletter (formulaire de l'accueil et du blog)
//   /newsletter/confirmer?jeton=…     confirmer son inscription (lien reçu par email)
//   /newsletter/desinscrire?jeton=…   se désinscrire (lien en bas de chaque email)
// ============================================================

return [
    'nom'                => 'Publications',
    'reservee_au_module' => reglage('service_publications'),
    'pages' => [
        ''        => ['fichier' => 'index',   'niveau' => 'membre'],
        'ecrire'  => ['fichier' => 'ecrire',  'niveau' => 'membre'],
        'article' => ['fichier' => 'article', 'niveau' => 'membre'],
        'image'   => ['fichier' => 'image',   'niveau' => 'membre'],
    ],
    'pages_communes' => [
        'blog'       => ['fichier' => 'blog',         'acces' => 'public'],
        'blog/image' => ['fichier' => 'blog-image',   'acces' => 'public'],
        'blog/*'     => ['fichier' => 'blog-article', 'acces' => 'public'],
        'newsletter'             => ['fichier' => 'newsletter',             'acces' => 'public'],
        'newsletter/confirmer'   => ['fichier' => 'newsletter-confirmer',   'acces' => 'public'],
        'newsletter/desinscrire' => ['fichier' => 'newsletter-desinscrire', 'acces' => 'public'],
    ],
    'prises' => [
        'tableau_de_bord' => 'publications_bloc_tableau_de_bord',
        // Le dernier article, sur l'accueil du site public
        'dernier_article' => 'publications_dernier_article',
        // Le formulaire d'inscription à la newsletter, sur l'accueil du site public
        'formulaire_newsletter' => 'publications_formulaire_newsletter',
        // Le robot (toutes les 10 minutes) : envoyer la newsletter des articles parus
        'robot' => 'publications_robot',
    ],
];
