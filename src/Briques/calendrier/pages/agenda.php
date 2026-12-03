<?php
declare(strict_types=1);

// ============================================================
// L'agenda personnel, au format iCalendar : le téléphone (ou Google Agenda)
// relit cette adresse régulièrement, sans se connecter. C'est le jeton
// secret de l'adresse qui dit à qui est l'agenda.
// ============================================================

$personne = calendrier_membre_par_jeton((string) ($_GET['jeton'] ?? ''));
if ($personne === null) {
    // Mauvais jeton (ou changé depuis) : on ne dit rien de plus
    page_erreur(404);
}

$contenu = calendrier_ics($personne);

header('Content-Type: text/calendar; charset=utf-8');
header('Content-Disposition: inline; filename="ekklesia.ics"');
// L'agenda d'une personne : jamais gardé en cache par un intermédiaire
header('Cache-Control: private, max-age=0, must-revalidate');
echo $contenu;
