<?php
declare(strict_types=1);

// ============================================================
// Créer, modifier ou supprimer un événement. Réservé aux admins : le
// gardien l'a vérifié (accès 'admin'). ?id=12 pour modifier.
// ============================================================

$evenement = isset($_GET['id']) ? calendrier_evenement((int) $_GET['id']) : null;
if (isset($_GET['id']) && $evenement === null) {
    message_flash('Cet événement n\'existe plus.', 'erreur');
    rediriger('/calendrier');
}

$saisie = $evenement ?? ['titre' => '', 'date_debut' => (string) ($_GET['date'] ?? ''), 'date_fin' => '', 'heure_debut' => '',
                         'heure_fin' => '', 'lieu' => '', 'description' => '', 'public' => 0, 'habituel' => 0];
$erreurs = [];

if (champ('action') === 'supprimer' && $evenement) {
    calendrier_supprimer_evenement((int) $evenement['id']);
    message_flash('Événement supprimé.');
    rediriger('/calendrier');
}

if (champ('action') === 'enregistrer') {
    $resultat = calendrier_enregistrer_evenement($evenement ? (int) $evenement['id'] : null, $_POST, (int) $membre['id']);
    if (is_int($resultat)) {
        message_flash($evenement ? 'Événement modifié.' : 'Événement ajouté au calendrier.');
        $date = calendrier_evenement($resultat)['date_debut'];
        rediriger('/calendrier?vue=mois&mois=' . substr($date, 0, 7));
    }
    $erreurs = $resultat;
    $saisie = $_POST + ['public' => 0, 'habituel' => 0];   // le formulaire se réaffiche avec ce qui avait été tapé
}

afficher_page_brique($evenement ? 'Modifier l\'événement' : 'Nouvel événement', 'evenement', [
    'evenement' => $evenement,
    'saisie'    => $saisie,
    'erreurs'   => $erreurs,
]);
