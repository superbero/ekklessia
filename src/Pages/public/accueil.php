<?php
declare(strict_types=1);

// ============================================================
// L'accueil du site public : l'ancienne page de l'église (docs/ancien-site/),
// avec ce qui se met à jour tout seul : le verset du jour, les événements
// publics du Calendrier et le dernier article du blog.
// Cette page est du noyau : elle ne connaît pas les briques par leur nom,
// elle leur demande par des prises (evenements_publics, dernier_article).
// ============================================================

$evenements = [];
foreach (contributions_globales('evenements_publics', 4) as $liste) {
    $evenements = [...$evenements, ...$liste];
}
usort($evenements, fn($a, $b) => [$a['date_debut'], $a['heure_debut'] ?? ''] <=> [$b['date_debut'], $b['heure_debut'] ?? '']);

$article = null;
foreach (contributions_globales('dernier_article') as $dernier) {
    $article ??= $dernier;
}

// Le formulaire de la newsletter, sous le dernier article (décision de Shirel)
$newsletter = null;
foreach (contributions_globales('formulaire_newsletter', '/') as $formulaire) {
    $newsletter ??= $formulaire;
}

afficher_page_publique('Église évangélique à Beauvais', DOSSIER_TEMPLATES . '/public/accueil.php', [
    'verset'     => verset_du_jour(),
    'evenements' => array_slice($evenements, 0, 4),
    'article'    => $article,
    'newsletter' => $newsletter,
], true);
