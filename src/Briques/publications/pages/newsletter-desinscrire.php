<?php
declare(strict_types=1);

// ============================================================
// Se désinscrire : le lien en bas de chaque email (?jeton=…).
// On demande un clic sur un bouton plutôt que de désinscrire dès l'ouverture
// du lien : certaines messageries ouvrent les liens toutes seules pour les
// vérifier, et désinscriraient les gens sans qu'ils le sachent.
// ============================================================

$jeton = (string) ($_POST['jeton'] ?? $_GET['jeton'] ?? '');
$abonne = publications_abonne_par_jeton($jeton);

if ($abonne !== null && $_SERVER['REQUEST_METHOD'] === 'POST') {
    publications_desinscrire((int) $abonne['id']);
    afficher_page_publique('Newsletter', chemin_template_brique('newsletter-message'), [
        'titre'   => 'Tu es désinscrit(e)',
        'message' => 'Ton adresse a été effacée : tu ne recevras plus d\'email pour les nouveaux articles.',
    ]);
    return;
}

afficher_page_publique('Newsletter', chemin_template_brique('newsletter-desinscrire'), [
    'abonne' => $abonne,
    'jeton'  => $jeton,
]);
