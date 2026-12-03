<?php
declare(strict_types=1);

// ============================================================
// Recevoir une image insérée dans un article (bouton « Image » de la
// barre d'outils, envoyée par ekklesia.js). Réponse en JSON :
// {ok: true, id: 12} → le script écrit ![image](12) dans le texte.
// ============================================================

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'message' => 'Envoi attendu.']);
    exit;
}

$article = publications_trouver((int) $module['id'], (int) champ('publication_id'));
if ($article === null || !publications_peut_modifier($membre, $module, $article)) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'message' => 'Tu ne peux pas modifier cet article.']);
    exit;
}

$resultat = publications_recevoir_image((int) $article['id'], (int) $membre['id'], $_FILES['image'] ?? []);
echo json_encode(is_int($resultat) ? ['ok' => true, 'id' => $resultat] : ['ok' => false, 'message' => $resultat]);
