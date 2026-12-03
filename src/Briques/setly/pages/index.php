<?php
declare(strict_types=1);

// /m/louange/setly tapé à la main : direction Setly Music (normalement,
// l'onglet y mène directement, dans un nouvel onglet du navigateur).

header('Location: ' . reglage('setly_adresse'), true, 302);
exit;
