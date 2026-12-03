<?php
declare(strict_types=1);

// Mentions légales du site (obligatoires) : qui publie le site, qui l'héberge.
// Les informations de l'église viennent de config/app.php (« eglise »).

afficher_page_publique('Mentions légales', DOSSIER_TEMPLATES . '/public/mentions-legales.php', [
    'eglise' => reglage('eglise', []),
]);
