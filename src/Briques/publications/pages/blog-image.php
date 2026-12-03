<?php
declare(strict_types=1);

// ============================================================
// Une image d'article. Publique si l'article est publié (le blog est ouvert
// aux visiteurs) ; sinon, seulement pour qui peut lire l'article.
// ============================================================

$image = publications_image((int) ($_GET['id'] ?? 0));
if ($image === null || !publications_image_visible($image, membre_connecte())) {
    page_erreur(404);
}

$chemin = publications_chemin_image($image['nom_stockage']);
if (!is_file($chemin)) {
    // Base et disque désynchronisés : on le signale (leçon n°4)
    throw new RuntimeException('Image absente du disque : ' . $image['nom_stockage']);
}

session_write_close();
// La compression automatique (.user.ini) fausserait la taille annoncée : coupée ici
@ini_set('zlib.output_compression', 'Off');
while (ob_get_level() > 0) {
    ob_end_clean();
}
header('Content-Type: ' . $image['type_mime']);
header('Content-Length: ' . filesize($chemin));
header('X-Content-Type-Options: nosniff');
// Une image publiée ne change jamais (une nouvelle image = un nouveau numéro) : le navigateur la garde
header($image['etat'] === 'publie' ? 'Cache-Control: public, max-age=604800' : 'Cache-Control: private, max-age=0');
readfile($chemin);
