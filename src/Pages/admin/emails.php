<?php
declare(strict_types=1);

// ============================================================
// Les emails enregistrés au lieu d'être envoyés (mode « fichier » de
// config/email.php, sur le Mac). Pour voir exactement ce que recevrait
// la personne. Admins seulement ; pas dans le menu (comme /migrations).
// ============================================================

$emails = emails_enregistres();
$choisi = $_GET['voir'] ?? array_key_first($emails);

afficher_page('Emails', 'admin/emails', [
    'mode'   => config_email()['mode'] ?? 'fichier',
    'emails' => $emails,
    'choisi' => is_string($choisi) && isset($emails[$choisi]) ? $choisi : null,
]);
