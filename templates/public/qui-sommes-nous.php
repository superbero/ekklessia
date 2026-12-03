<?php
// ============================================================
// Page « Qui sommes-nous » : Ce que nous croyons, Notre histoire, L'équipe pastorale.
// « Notre histoire » est cachée tant que son texte n'est pas écrit (décision de
// Shirel) : le jour venu, créer templates/public/sections/histoire.php sur le
// modèle des autres et l'afficher ici, entre la foi et l'équipe.
// Le bandeau des dons est ajouté par page-publique.php.
// ============================================================

$fond = alternance_fonds();
?>
<?php afficher('public/sections/foi', ['classe' => $fond()]); ?>
<?php afficher('public/sections/equipe', ['classe' => $fond()]); ?>
