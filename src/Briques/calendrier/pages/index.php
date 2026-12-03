<?php
declare(strict_types=1);

// ============================================================
// Le calendrier : en mois (grille) ou en liste, au choix ; le choix est
// retenu pour la visite suivante. Tous les membres validés le voient ;
// les admins y ajoutent les événements.
//   ?vue=mois|liste   ?mois=2026-11   ?masquer=1|0 (Liste : masquer les événements habituels)
// En vue Mois, toucher un jour l'ouvre en grand dans une fenêtre (ekklesia.js).
// ============================================================

$moi = (int) $membre['id'];

// Changer l'adresse d'agenda (si elle a été partagée par erreur)
if (champ('action') === 'changer_jeton') {
    calendrier_changer_jeton($moi);
    message_flash('Nouvelle adresse créée : l\'ancienne ne marche plus. Ajoute la nouvelle dans ton agenda.');
    rediriger('/calendrier#agenda');
}

// La vue choisie est retenue dans la session
if (in_array($_GET['vue'] ?? '', ['mois', 'liste'], true)) {
    $_SESSION['calendrier_vue'] = $_GET['vue'];
}
$vue = $_SESSION['calendrier_vue'] ?? 'liste';   // la liste se lit mieux sur téléphone

// Liste : masquer ce qui revient chaque semaine (cultes du dimanche, réunions
// de prière…) pour voir ce qui sort de l'ordinaire. Retenu aussi.
if (in_array($_GET['masquer'] ?? '', ['0', '1'], true)) {
    $_SESSION['calendrier_masquer'] = $_GET['masquer'] === '1';
}
$masquer = $_SESSION['calendrier_masquer'] ?? false;

$aujourdhui = new DateTimeImmutable('today');

if ($vue === 'mois') {
    $mois = DateTimeImmutable::createFromFormat('!Y-m', (string) ($_GET['mois'] ?? '')) ?: $aujourdhui->modify('first day of this month');
    // La grille commence un lundi et finit un dimanche
    $debut_grille = $mois->modify('monday this week');
    $fin_grille = $mois->modify('last day of this month')->modify('sunday this week');
    $elements = calendrier_elements($membre, $debut_grille->format('Y-m-d'), $fin_grille->format('Y-m-d'));
} else {
    // La liste : ce qui arrive dans les 3 prochains mois
    $mois = $aujourdhui;
    $debut_grille = $fin_grille = null;
    $elements = calendrier_elements($membre, $aujourdhui->format('Y-m-d'), $aujourdhui->modify('+3 months')->format('Y-m-d'));
    if ($masquer) {
        foreach ($elements as $date => $du_jour) {
            $elements[$date] = array_values(array_filter($du_jour, fn($el) => !$el['habituel']));
        }
        $elements = array_filter($elements);
    }
}

$jeton = calendrier_jeton($moi);

afficher_page_brique('Calendrier', 'index', [
    'vue'          => $vue,
    'mois'         => $mois,
    'debut_grille' => $debut_grille,
    'fin_grille'   => $fin_grille,
    'masquer'      => $masquer,
    'elements'     => $elements,
    'aujourdhui'   => $aujourdhui->format('Y-m-d'),
    'admin'        => est_admin($membre),
    'adresse'      => calendrier_adresse_agenda($jeton),
]);
