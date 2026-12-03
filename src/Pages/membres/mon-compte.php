<?php
declare(strict_types=1);

// ============================================================
// Mon compte : modifier ses informations, son email, son mot de passe,
// ou supprimer son compte. Quatre formulaires sur la même page ; le champ
// caché « action » dit lequel a été envoyé.
// Le mot de passe actuel est redemandé pour l'email, le mot de passe
// et la suppression (décision du plan) : si quelqu'un trouve le téléphone
// déverrouillé d'un membre, il ne peut pas lui voler son compte.
// ============================================================

$id = (int) $membre['id'];
$action = champ('action');
$erreurs = [];   // ['infos' => [champ => message], 'email' => [...], ...]

// --- Prénom, nom, téléphone ------------------------------------
if ($action === 'infos') {
    $prenom = champ('prenom');
    $nom = champ('nom');
    $telephone = normaliser_telephone(champ('telephone'));

    if ($e = erreur_nom($prenom, 'prénom')) $erreurs['infos']['prenom'] = $e;
    if ($e = erreur_nom($nom, 'nom'))       $erreurs['infos']['nom'] = $e;
    if ($telephone === '') $erreurs['infos']['telephone'] = 'Ce numéro n\'est pas valable. Exemple : 06 12 34 56 78';

    if (empty($erreurs['infos'])) {
        modifier_infos_membre($id, $prenom, $nom, $telephone);
        message_flash('Tes informations ont été enregistrées.');
        rediriger('/mon-compte');
    }
}

// --- Email ---------------------------------------------------------
if ($action === 'email') {
    $email = normaliser_email(champ('nouvel_email'));

    if ($email === '') {
        $erreurs['email']['nouvel_email'] = 'Cet email n\'est pas valable.';
    } elseif (email_deja_utilise($email, $id)) {
        $erreurs['email']['nouvel_email'] = 'Un autre compte utilise déjà cet email.';
    }
    if (!mot_de_passe_correct($id, champ_mot_de_passe('mot_de_passe_actuel'))) {
        $erreurs['email']['mot_de_passe_actuel'] = 'Mot de passe incorrect.';
    }

    if (empty($erreurs['email'])) {
        modifier_email_membre($id, $email);
        message_flash('Ton email a été modifié.');
        rediriger('/mon-compte');
    }
}

// --- Mot de passe ----------------------------------------------------
if ($action === 'mot_de_passe') {
    $nouveau = champ_mot_de_passe('nouveau');

    if (!mot_de_passe_correct($id, champ_mot_de_passe('mot_de_passe_actuel'))) {
        $erreurs['mot_de_passe']['mot_de_passe_actuel'] = 'Mot de passe incorrect.';
    }
    if ($e = erreur_mot_de_passe($nouveau)) {
        $erreurs['mot_de_passe']['nouveau'] = $e;
    } elseif ($nouveau !== champ_mot_de_passe('confirmation')) {
        $erreurs['mot_de_passe']['confirmation'] = 'Les deux mots de passe ne sont pas identiques.';
    }

    if (empty($erreurs['mot_de_passe'])) {
        modifier_mot_de_passe_membre($id, $nouveau);
        // Les autres appareils connectés avec l'ancien mot de passe sont déconnectés
        fermer_autres_souvenirs($id);
        message_flash('Ton mot de passe a été modifié. Tes autres appareils ont été déconnectés.');
        rediriger('/mon-compte');
    }
}

// --- Suppression du compte -------------------------------------------
if ($action === 'supprimer') {
    if (!mot_de_passe_correct($id, champ_mot_de_passe('mot_de_passe_actuel'))) {
        $erreurs['supprimer']['mot_de_passe_actuel'] = 'Mot de passe incorrect.';
    }
    if (!isset($_POST['confirmer'])) {
        $erreurs['supprimer']['confirmer'] = 'Coche la case pour confirmer.';
    }
    if (est_admin($membre) && nombre_admins() <= 1) {
        // Sinon plus personne ne pourrait valider les comptes ni gérer Ekklesia
        $erreurs['supprimer']['general'] = 'Tu es le dernier admin : nomme d\'abord un autre admin avant de supprimer ton compte.';
    }

    if (empty($erreurs['supprimer'])) {
        supprimer_membre($id);
        fermer_session();
        message_flash('Ton compte et tes données ont été supprimés.');
        rediriger('/connexion');
    }
}

// En haut de la page : admin, et de quels services on est responsable (demande de Shirel)
$responsable_de = array_column(array_filter(
    appartenances_membre($id),
    fn($a) => $a['role'] === 'responsable' && $a['statut'] === 'accepte'
), 'nom');

afficher_page('Mon compte', 'membres/mon-compte', [
    'membre'  => $membre,
    'est_admin'      => est_admin($membre),
    'responsable_de' => $responsable_de,
    'erreurs' => $erreurs,
    // En cas d'erreur, on réaffiche ce qui avait été tapé (sauf les mots de passe)
    'saisie'  => $action === 'infos'
        ? ['prenom' => champ('prenom'), 'nom' => champ('nom'), 'telephone' => champ('telephone')]
        : ['prenom' => $membre['prenom'], 'nom' => $membre['nom'], 'telephone' => afficher_telephone($membre['telephone'])],
    'nouvel_email' => $action === 'email' ? champ('nouvel_email') : '',
]);
