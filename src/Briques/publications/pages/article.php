<?php
declare(strict_types=1);

// ============================================================
// L'article tel qu'il apparaîtra sur le blog, avec ce qu'on peut en faire :
//   l'auteur : Modifier, Envoyer au responsable, Supprimer ;
//   le responsable : Publier, Programmer, Renvoyer à l'auteur, Retirer du blog ;
//   un admin : modifier ou retirer un article publié.
// ============================================================

$module_id = (int) $module['id'];
$id = (int) ($_GET['id'] ?? 0);
$article = publications_trouver($module_id, $id);
if ($article === null || !publications_peut_lire($membre, $module, $article)) {
    page_erreur(404);
}

$ici = url_module($module['slug'], 'publications', 'article') . '?id=' . $id;
$liste = url_module($module['slug'], 'publications');
$responsable = publications_peut_publier($membre, $module);
$auteur = (int) $article['auteur_id'] === (int) $membre['id'];
$modifiable = publications_peut_modifier($membre, $module, $article);

$action = champ('action');
if ($action !== '') {
    $permis = match ($action) {
        'envoyer'   => $auteur,
        'publier', 'programmer', 'renvoyer', 'newsletter' => $responsable,
        'retirer'   => $responsable || est_admin($membre),
        'supprimer' => $modifiable,
        default     => false,
    };
    if (!$permis) {
        page_erreur(403);
    }

    if ($action === 'supprimer') {
        publications_supprimer($module_id, $id);
        message_flash('Article supprimé.');
        rediriger($liste);
    }

    // La case « Envoyer aux abonnés » (cochée d'office, décision de Shirel)
    if ($action === 'newsletter') {
        $resultat = publications_regler_newsletter($module_id, $id, isset($_POST['envoyer']));
        message_flash($resultat === true ? (isset($_POST['envoyer']) ? 'Il partira aux abonnés à sa parution.' : 'Il ne partira pas aux abonnés.') : $resultat,
            $resultat === true ? 'succes' : 'erreur');
        rediriger($ici);
    }

    $resultat = publications_changer_etat($module_id, $id, $action, (int) $membre['id'], champ('quand'));
    if ($resultat !== true) {
        message_flash($resultat, 'erreur');
        rediriger($ici);
    }
    message_flash([
        'envoyer'  => 'Article envoyé au responsable : il le publiera.',
        'publier'  => 'Article publié sur le blog.',
        'programmer' => 'Publication programmée : l\'article apparaîtra sur le blog à la date choisie.',
        'renvoyer' => 'Article rendu à son auteur (il redevient un brouillon).',
        'retirer'  => 'Article retiré du blog. Il attend dans « À publier ».',
    ][$action]);
    rediriger(in_array($action, ['publier', 'programmer', 'retirer'], true) ? $ici : $liste);
}

afficher_page_brique('Aperçu de l\'article', 'article', [
    'article'     => $article,
    'html'        => publications_en_html($article),
    'responsable' => $responsable,
    'auteur'      => $auteur,
    'modifiable'  => $modifiable,
    'admin'       => est_admin($membre),
    'programme'   => publications_est_programme($article),
    'abonnes'     => $responsable ? publications_nombre_abonnes() : 0,
    'envoi'       => $article['newsletter_prepare_le'] !== null ? publications_etat_newsletter($id) : null,
]);
