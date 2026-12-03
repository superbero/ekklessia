<?php
declare(strict_types=1);

// ============================================================
// Protection CSRF (Cross-Site Request Forgery, « falsification
// de requête intersite »).
// Le danger : un site piégé pourrait faire envoyer un formulaire
// à Ekklesia par ton navigateur, avec ta session, sans que tu le voies
// (ex. supprimer ton compte). Parade : chaque formulaire contient un
// jeton secret rangé dans la session ; un site extérieur ne le connaît
// pas, donc sa requête est refusée.
// ============================================================

/**
 * Renvoie le jeton CSRF de la session (le crée au premier appel).
 */
function jeton_csrf(): string
{
    if (empty($_SESSION['jeton_csrf'])) {
        // random_bytes : vrai hasard cryptographique, impossible à deviner
        $_SESSION['jeton_csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['jeton_csrf'];
}

/**
 * Le champ caché à mettre dans chaque formulaire :
 *   <form method="post"> <?= champ_csrf() ?> ... </form>
 */
function champ_csrf(): string
{
    return '<input type="hidden" name="jeton_csrf" value="' . e(jeton_csrf()) . '">';
}

/**
 * Vérifie le jeton d'un formulaire envoyé en POST.
 * Appelé par le gardien pour TOUTES les requêtes POST :
 * aucune page n'a à y penser elle-même.
 */
function verifier_csrf(): void
{
    $recu = $_POST['jeton_csrf'] ?? '';
    // hash_equals compare en temps constant : on ne peut pas deviner
    // le jeton caractère par caractère en mesurant le temps de réponse
    if (!is_string($recu) || empty($_SESSION['jeton_csrf']) || !hash_equals($_SESSION['jeton_csrf'], $recu)) {
        page_erreur(403);
    }
}
