<?php
declare(strict_types=1);

// ============================================================
// Connexion : email + mot de passe (+ « rester connecté »).
// Le jeton CSRF a déjà été vérifié par le gardien.
// ============================================================

if (membre_connecte() !== null) {
    rediriger('/tableau-de-bord');
}

$erreur = null;
$email = '';
$rester_connecte = true;   // coché par défaut (décision du plan)

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Même un email mal formé est gardé tel quel pour compter les échecs
    $email = normaliser_email(champ('email')) ?: mb_strtolower(champ('email'));
    $mot_de_passe = champ_mot_de_passe('mot_de_passe');
    $rester_connecte = isset($_POST['rester_connecte']);

    if ($email === '' || $mot_de_passe === '') {
        $erreur = 'Remplis ton email et ton mot de passe.';
    } elseif (email_bloque($email)) {
        $erreur = 'Trop de tentatives ratées. Réessaie dans ' . DUREE_BLOCAGE . ' minutes.';
    } else {
        $membre_id = verifier_identifiants($email, $mot_de_passe);

        if ($membre_id === null) {
            noter_echec($email);
            // Toujours le même message : on ne révèle pas si l'email existe
            $erreur = 'Email ou mot de passe incorrect.';
        } else {
            effacer_echecs($email);
            ouvrir_session($membre_id, $rester_connecte);

            // Retour sur la page voulue avant la connexion, s'il y en avait une
            $destination = adresse_interne($_SESSION['apres_connexion'] ?? null, '/tableau-de-bord');
            unset($_SESSION['apres_connexion']);
            rediriger($destination);
        }
    }
}

afficher_page_seule('Connexion', 'public/connexion', [
    'erreur'          => $erreur,
    'email'           => $email,
    'rester_connecte' => $rester_connecte,
]);
