<?php
declare(strict_types=1);

// ============================================================
// Outils pour les formulaires : lire et nettoyer ce qui est envoyé,
// vérifier les champs, et afficher un message après une action.
// Partagés par toutes les pages (inscription, Mon compte, briques...)
// pour que les mêmes règles s'appliquent partout (leçon n°7).
// ============================================================

/**
 * Lit un champ texte envoyé en POST, sans espaces autour.
 * Renvoie '' si absent ou si ce n'est pas du texte (ex. un tableau envoyé par un pirate).
 */
function champ(string $nom): string
{
    $valeur = $_POST[$nom] ?? '';
    return is_string($valeur) ? trim($valeur) : '';
}

/**
 * Lit un mot de passe envoyé en POST, tel quel : surtout pas de trim(),
 * un espace au début ou à la fin peut faire partie du mot de passe.
 */
function champ_mot_de_passe(string $nom): string
{
    $valeur = $_POST[$nom] ?? '';
    return is_string($valeur) ? $valeur : '';
}

/**
 * Une adresse de retour sûre : seulement une page de NOTRE site.
 * Sans ce contrôle, un lien piégé pourrait renvoyer vers un faux site
 * juste après la connexion (« redirection ouverte »).
 */
function adresse_interne(?string $adresse, string $par_defaut): string
{
    // Un chemin de notre site, avec éventuellement des paramètres simples (?dossier=12)
    if (is_string($adresse) && preg_match('#^/[a-z0-9/-]*(\?[a-z0-9_=&-]*)?$#', $adresse)) {
        return $adresse;
    }
    return $par_defaut;
}

/**
 * Un email en minuscules et sans espaces, ou '' s'il n'est pas valable.
 */
function normaliser_email(string $email): string
{
    $email = mb_strtolower(trim($email));
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false && mb_strlen($email) <= 255 ? $email : '';
}

/**
 * Met un numéro de téléphone au format international, ex. +33612345678.
 * Accepte « 06 12 34 56 78 », « 06.12.34.56.78 », « +33 6 12 34 56 78 », « 0033... ».
 * Renvoie '' si le numéro n'est pas valable.
 * Le format international est obligatoire pour les liens WhatsApp du planning.
 */
function normaliser_telephone(string $telephone): string
{
    $tel = preg_replace('/[\s.\-()]/', '', $telephone);

    if (str_starts_with($tel, '00')) {
        $tel = '+' . substr($tel, 2);
    } elseif (preg_match('/^0\d{9}$/', $tel)) {
        $tel = '+33' . substr($tel, 1);   // numéro français : 0 → +33
    }

    // + suivi de 8 à 15 chiffres (norme internationale)
    return preg_match('/^\+\d{8,15}$/', $tel) ? $tel : '';
}

/**
 * Affichage lisible d'un numéro français : +33612345678 → 06 12 34 56 78
 */
function afficher_telephone(string $telephone): string
{
    if (preg_match('/^\+33(\d{9})$/', $telephone, $m)) {
        return trim(chunk_split('0' . $m[1], 2, ' '));
    }
    return $telephone;
}

/**
 * Vérifie les règles du mot de passe (décidées dans le plan).
 * Renvoie le message d'erreur, ou null si le mot de passe convient.
 */
function erreur_mot_de_passe(string $mot_de_passe): ?string
{
    // \p{Ll} = n'importe quelle minuscule, accents compris (é compte) ; /u = UTF-8
    $ok = mb_strlen($mot_de_passe) >= 8
        && preg_match('/\p{Ll}/u', $mot_de_passe)
        && preg_match('/\p{Lu}/u', $mot_de_passe)
        && preg_match('/\d/', $mot_de_passe)
        && preg_match('/[^\p{L}\d]/u', $mot_de_passe);

    return $ok ? null : 'Le mot de passe doit faire au moins 8 caractères, avec une minuscule, une majuscule, un chiffre et un symbole.';
}

/**
 * Vérifie un prénom ou un nom. Renvoie le message d'erreur, ou null.
 */
function erreur_nom(string $valeur, string $libelle): ?string
{
    if ($valeur === '') {
        return "Le $libelle est obligatoire.";
    }
    if (mb_strlen($valeur) > 100) {
        return "Le $libelle est trop long (100 caractères maximum).";
    }
    return null;
}

// ------------------------------------------------------------
// Messages « flash » : un message affiché une seule fois sur la page
// suivante (ex. « Modifications enregistrées » après un formulaire).
// On redirige après chaque formulaire envoyé : sinon, actualiser la page
// renverrait le formulaire une deuxième fois.
// ------------------------------------------------------------

function message_flash(string $texte, string $type = 'succes'): void
{
    $_SESSION['messages_flash'][] = ['texte' => $texte, 'type' => $type];
}

/**
 * Renvoie les messages en attente et les efface (ils ne s'affichent qu'une fois).
 */
function lire_messages_flash(): array
{
    $messages = $_SESSION['messages_flash'] ?? [];
    unset($_SESSION['messages_flash']);
    return $messages;
}
