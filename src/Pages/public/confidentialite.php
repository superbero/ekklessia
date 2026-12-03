<?php
declare(strict_types=1);

// Confidentialité (RGPD) : quelles données le site garde, pourquoi, qui les
// voit, combien de temps, et comment les voir, les corriger ou les effacer.

afficher_page_publique('Confidentialité', DOSSIER_TEMPLATES . '/public/confidentialite.php', [
    'eglise' => reglage('eglise', []),
]);
