<?php
declare(strict_types=1);

// Confirmer son inscription : le lien reçu par email (?jeton=…).

$abonne = publications_abonne_par_jeton((string) ($_GET['jeton'] ?? ''));
if ($abonne !== null) {
    publications_confirmer_abonne((int) $abonne['id']);
}

afficher_page_publique('Newsletter', chemin_template_brique('newsletter-message'), [
    'titre'   => $abonne !== null ? 'Inscription confirmée' : 'Lien plus valable',
    'message' => $abonne !== null
        ? 'C\'est fait : tu recevras un email à chaque nouvel article du blog. Tu pourras te désinscrire en un clic, en bas de chaque email.'
        : 'Ce lien ne marche plus : l\'inscription a peut-être expiré (7 jours pour confirmer). Tu peux te réinscrire depuis le blog.',
]);
