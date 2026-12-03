<?php
declare(strict_types=1);

// ============================================================
// Recevoir un dépôt. Deux façons d'arriver :
//   - en morceaux de 5 Mo (ekklesia.js), pour que même un très gros fichier
//     passe : réponse en JSON, morceau par morceau ;
//   - d'un seul coup (navigateur sans JavaScript) : formulaire classique.
// Le gardien a vérifié la connexion et le jeton CSRF.
// ============================================================

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    rediriger('/fichiers');
}

$module = fichiers_module((int) champ('module_id'));
$dossier_id = (int) champ('dossier_id') ?: null;
if (!fichiers_peut_voir($membre, $module) || ($dossier_id && fichiers_dossier($module, $dossier_id) === null)) {
    page_erreur(403);
}
$retour = fichiers_adresse($module, $dossier_id);

// --- En morceaux -------------------------------------------------------
if (champ('envoi') !== '') {
    header('Content-Type: application/json; charset=utf-8');
    try {
        $complet = fichiers_recevoir_morceau((int) $membre['id'], champ('envoi'), (int) champ('numero'), (int) champ('total'), $_FILES['morceau'] ?? []);
        if ($complet === null) {
            echo json_encode(['ok' => true, 'fini' => false]);
            exit;
        }
        $resultat = fichiers_ranger($membre, $module, $dossier_id, champ('nom'), $complet);
        echo json_encode($resultat === true ? ['ok' => true, 'fini' => true] : ['ok' => false, 'message' => $resultat]);
    } catch (Throwable $erreur) {
        http_response_code(400);
        echo json_encode(['ok' => false, 'message' => $erreur->getMessage()]);
    }
    exit;
}

// --- D'un seul coup (sans JavaScript) ------------------------------------
$fichiers = $_FILES['fichiers'] ?? null;
if (!is_array($fichiers) || !is_array($fichiers['name'] ?? null)) {
    message_flash('Choisis au moins un fichier.', 'erreur');
    rediriger($retour);
}
$nombre = 0;
foreach ($fichiers['name'] as $i => $nom) {
    if ($fichiers['error'][$i] !== UPLOAD_ERR_OK || !is_uploaded_file($fichiers['tmp_name'][$i])) {
        message_flash('« ' . $nom . ' » n\'est pas arrivé (trop gros pour un envoi d\'un seul coup ?).', 'erreur');
        continue;
    }
    $temporaire = fichiers_dossier_stockage('envois') . '/' . bin2hex(random_bytes(16)) . '.partiel';
    if (!move_uploaded_file($fichiers['tmp_name'][$i], $temporaire)) {
        message_flash('« ' . $nom . ' » n\'a pas pu être enregistré.', 'erreur');
        continue;
    }
    $resultat = fichiers_ranger($membre, $module, $dossier_id, (string) $nom, $temporaire);
    if ($resultat === true) {
        $nombre++;
    } else {
        message_flash($resultat, 'erreur');
    }
}
if ($nombre > 0) {
    message_flash($nombre . ' fichier(s) déposé(s).');
}
rediriger($retour);
