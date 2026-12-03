<?php
declare(strict_types=1);

// ============================================================
// Ouvrir (ou télécharger avec &telecharger=1) un fichier.
// Le fichier n'est envoyé qu'après vérification des droits : un lien copié
// ne marche pas pour quelqu'un qui n'a pas de compte ou pas accès au dossier.
// ============================================================

$fichier = fichiers_fichier((int) ($_GET['id'] ?? 0));
if ($fichier === null || !fichiers_peut_ouvrir($membre, $fichier)) {
    page_erreur(404);   // on ne dit pas « interdit » : on ne révèle pas qu'il existe
}

$chemin = fichiers_chemin_disque($fichier['nom_stockage']);
if (!is_file($chemin)) {
    // Base et disque désynchronisés : on le signale au lieu d'envoyer un fichier vide (leçon n°4)
    throw new RuntimeException('Fichier absent du disque : ' . $fichier['nom_stockage']);
}

// Le navigateur ouvre lui-même les PDF, images, sons et vidéos ; le reste se télécharge
$ouvrable = in_array($fichier['type_mime'], FICHIERS_TYPES_OUVRABLES, true);
$mode = $ouvrable && empty($_GET['telecharger']) ? 'inline' : 'attachment';
$nom_ascii = preg_replace('/[^A-Za-z0-9._ -]/', '_', $fichier['nom']);

session_write_close();   // un gros fichier ne doit pas bloquer les autres pages du membre
// La compression automatique (.user.ini) fausserait la taille annoncée : coupée ici
@ini_set('zlib.output_compression', 'Off');
while (ob_get_level() > 0) {
    ob_end_clean();
}
set_time_limit(0);

header('Content-Type: ' . ($ouvrable ? $fichier['type_mime'] : 'application/octet-stream'));
header('Content-Length: ' . filesize($chemin));
header('Content-Disposition: ' . $mode . '; filename="' . $nom_ascii . '"; filename*=UTF-8\'\'' . rawurlencode($fichier['nom']));
// Le navigateur ne doit pas deviner un autre type (un fichier ne devient jamais une page web)
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, max-age=0');

$flux = fopen($chemin, 'rb');
if ($flux === false) {
    throw new RuntimeException('Lecture impossible : ' . $fichier['nom_stockage']);
}
fpassthru($flux);   // envoyé petit à petit : un fichier de plusieurs Go ne remplit pas la mémoire
fclose($flux);
