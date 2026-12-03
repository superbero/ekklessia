<?php
declare(strict_types=1);

// ============================================================
// Le dossier « Église de Réveil » : visible par tous les membres, avec
// dedans les dossiers des modules dont la personne fait partie.
// ?dossier=12 : un de ses sous-dossiers.
// ============================================================

$dossier_id = (int) ($_GET['dossier'] ?? 0) ?: null;
fichiers_traiter_actions($membre, null, $dossier_id);

afficher_page_brique('Fichiers', 'dossier', fichiers_vue_dossier($membre, null, $dossier_id));
