<?php
declare(strict_types=1);

// ============================================================
// Inscription : création d'un compte « en attente ».
// Chaque module coché devient une demande. À la validation du compte
// par un admin (étape 4), les groupes passeront en « accepté » ;
// les services resteront en demande jusqu'à l'accord du responsable.
// ============================================================

if (membre_connecte() !== null) {
    rediriger('/tableau-de-bord');
}

// Modules qu'on peut demander à rejoindre (pas Administration)
$modules_proposes = modules_proposes();

$valeurs = ['prenom' => '', 'nom' => '', 'email' => '', 'telephone' => ''];
$coches  = [];
$erreurs = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Piège à robots : ce champ est invisible pour un humain. S'il est
    // rempli, c'est un robot : on fait semblant que tout s'est bien passé,
    // sans rien créer (pour ne pas lui apprendre à contourner le piège).
    if (champ('site_web') !== '') {
        message_flash('Ton compte va être validé par un admin. Tu recevras un email quand ce sera fait.');
        rediriger('/connexion');
    }

    $valeurs = [
        'prenom'    => champ('prenom'),
        'nom'       => champ('nom'),
        'email'     => champ('email'),
        'telephone' => champ('telephone'),
    ];
    $mot_de_passe = champ_mot_de_passe('mot_de_passe');
    $confirmation = champ_mot_de_passe('confirmation');

    // Seulement des ids de modules réellement proposés
    $ids_proposes = array_column($modules_proposes, 'id');
    $recus = is_array($_POST['modules'] ?? null) ? $_POST['modules'] : [];
    $coches = array_values(array_intersect($ids_proposes, array_map('intval', $recus)));

    if ($e = erreur_nom($valeurs['prenom'], 'prénom')) $erreurs['prenom'] = $e;
    if ($e = erreur_nom($valeurs['nom'], 'nom'))       $erreurs['nom'] = $e;

    $email = normaliser_email($valeurs['email']);
    if ($email === '') {
        $erreurs['email'] = 'Cet email n\'est pas valable.';
    } elseif (email_deja_utilise($email)) {
        $erreurs['email'] = 'Un compte existe déjà avec cet email.';
    }

    $telephone = normaliser_telephone($valeurs['telephone']);
    if ($telephone === '') {
        $erreurs['telephone'] = 'Ce numéro n\'est pas valable. Exemple : 06 12 34 56 78';
    }

    if ($e = erreur_mot_de_passe($mot_de_passe)) {
        $erreurs['mot_de_passe'] = $e;
    } elseif ($mot_de_passe !== $confirmation) {
        $erreurs['confirmation'] = 'Les deux mots de passe ne sont pas identiques.';
    }

    if ($erreurs === []) {
        creer_membre($valeurs['prenom'], $valeurs['nom'], $email, $telephone, $mot_de_passe, $coches);

        // L'email de confirmation partira quand l'envoi d'emails sera réglé (étape 13)
        message_flash('Ton compte va être validé par un admin. Tu recevras un email quand ce sera fait.');
        rediriger('/connexion');
    }
}

afficher_page_seule('Créer un compte', 'public/inscription', [
    'valeurs'          => $valeurs,
    'erreurs'          => $erreurs,
    'modules_proposes' => $modules_proposes,
    'coches'           => $coches,
]);
