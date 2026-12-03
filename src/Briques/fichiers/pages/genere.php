<?php
declare(strict_types=1);

// ============================================================
// Ouvrir un fichier fabriqué par une brique du module (ex. « Appel 2026-2027 »
// de la brique Enfants). Mêmes droits que le dossier du module : ses membres
// et les admins. Le fichier est fabriqué maintenant, il est donc toujours à jour.
// ============================================================

$module = fichiers_module((int) ($_GET['module'] ?? 0));
$code = (string) ($_GET['brique'] ?? '');
$cle = (string) ($_GET['cle'] ?? '');

if ($module === null || !fichiers_peut_voir($membre, $module) || !preg_match('/^[a-z0-9-]+$/', $cle)) {
    page_erreur(404);   // on ne révèle pas ce qui existe
}

// Seulement une brique cochée dans ce module, qui fabrique bien des fichiers
$fichier = contributions_module('fichier_genere', $module, $cle)[$code] ?? null;
if ($fichier === null) {
    page_erreur(404);
}

$nom_ascii = preg_replace('/[^A-Za-z0-9._ -]/', '_', $fichier['nom']);
header('Content-Type: ' . $fichier['type'] . '; charset=utf-8');
header('Content-Length: ' . strlen($fichier['contenu']));
header('Content-Disposition: attachment; filename="' . $nom_ascii . '"; filename*=UTF-8\'\'' . rawurlencode($fichier['nom']));
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, max-age=0');
echo $fichier['contenu'];
