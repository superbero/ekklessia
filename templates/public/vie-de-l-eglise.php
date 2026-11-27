<?php
// ============================================================
// Page « Vie de l'église » : Horaires, Activités, Enfants, Baptême.
// Le bandeau des dons est ajouté par page-publique.php.
// ============================================================

$fond = alternance_fonds();
?>
<?php afficher('public/sections/horaires', ['classe' => $fond()]); ?>
<?php afficher('public/sections/activites', ['classe' => $fond()]); ?>
<?php afficher('public/sections/enfants', ['classe' => $fond()]); ?>
<?php afficher('public/sections/bapteme', ['classe' => $fond()]); ?>
