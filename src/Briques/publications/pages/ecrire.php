<?php
declare(strict_types=1);

// ============================================================
// Écrire ou modifier un article (?id=…).
// Trois boutons : Enregistrer, Envoyer au responsable (l'auteur, sur un
// brouillon), Publier (le responsable). Le texte est toujours enregistré
// avant de changer d'état : rien n'est perdu si l'envoi est refusé.
// ============================================================

$module_id = (int) $module['id'];
$id = (int) ($_GET['id'] ?? 0);
$article = publications_trouver($module_id, $id);
if ($article === null || !publications_peut_modifier($membre, $module, $article)) {
    page_erreur(404);
}

$ici = url_module($module['slug'], 'publications', 'ecrire') . '?id=' . $id;
$apercu = url_module($module['slug'], 'publications', 'article') . '?id=' . $id;
$responsable = publications_peut_publier($membre, $module);
$auteur = (int) $article['auteur_id'] === (int) $membre['id'];
$erreur = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $titre = champ('titre');
    $texte = is_string($_POST['texte'] ?? null) ? $_POST['texte'] : '';
    $resultat = publications_enregistrer($module_id, $id, $titre, $texte);

    if ($resultat !== true) {
        $erreur = $resultat;
        $article['titre'] = $titre;
        $article['texte'] = $texte;
    } else {
        $action = champ('action');
        if ($action === 'envoyer' && $auteur && $article['etat'] === 'brouillon') {
            $resultat = publications_changer_etat($module_id, $id, 'envoyer', (int) $membre['id']);
            $succes = ['Article envoyé au responsable : il le publiera.', url_module($module['slug'], 'publications')];
        } elseif ($action === 'publier' && $responsable && $article['etat'] !== 'publie') {
            $resultat = publications_changer_etat($module_id, $id, 'publier', (int) $membre['id']);
            $succes = ['Article publié sur le blog.', $apercu];
        } elseif ($action === 'programmer' && $responsable && ($article['etat'] !== 'publie' || publications_est_programme($article))) {
            $resultat = publications_changer_etat($module_id, $id, 'programmer', (int) $membre['id'], champ('quand'));
            $succes = ['Publication programmée : l\'article apparaîtra sur le blog à la date choisie.', $apercu];
        } elseif ($action === 'apercu') {
            $succes = ['Enregistré.', $apercu];
        } else {
            $succes = ['Enregistré.', $ici];
        }

        if ($resultat !== true) {
            message_flash('Enregistré, mais pas encore en ligne : ' . $resultat, 'erreur');
            rediriger($ici);
        }
        message_flash($succes[0]);
        rediriger($succes[1]);
    }
}

afficher_page_brique($article['titre'] !== '' ? 'Modifier l\'article' : 'Nouvel article', 'ecrire', [
    'article'     => $article,
    'erreur'      => $erreur,
    'responsable' => $responsable,
    'auteur'      => $auteur,
    'apercu'      => $apercu,
    'programme'   => publications_est_programme($article),
]);
