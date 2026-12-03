<?php
declare(strict_types=1);

// ============================================================
// SSO Ekklesia → SetlyMusic.
// Ekklesia est le fournisseur d'identité : quand un membre clique sur
// « Setly Music », on génère un JWT signé et on le redirige vers
// sso-login.php côté SetlyMusic. Aucun mot de passe ne circule.
//
// Réglages et secret dans config/setlymusic.php (jamais versionné).
// Chargé par bootstrap.php, comme les autres outils du noyau.
// ============================================================

/**
 * Les réglages SSO (config/setlymusic.php), lus une seule fois.
 * Lève une erreur claire si le fichier manque.
 */
function sso_setlymusic_config(): array
{
    static $config = null;
    if ($config === null) {
        $fichier = RACINE . '/config/setlymusic.php';
        if (!is_file($fichier)) {
            throw new RuntimeException(
                'config/setlymusic.php manque : copier config/setlymusic.exemple.php et le remplir'
            );
        }
        $config = require $fichier;
    }
    return $config;
}

/**
 * Encode en base64 URL-safe (sans +, /, =) — le format du JWT.
 * Préfixée par « sso_setlymusic_ » pour respecter la règle des noms.
 */
function sso_setlymusic_base64url(string $donnees): string
{
    return rtrim(strtr(base64_encode($donnees), '+/', '-_'), '=');
}

/**
 * Les rôles du membre par module Ekklesia : ['louange' => 'responsable', …].
 * Setly ne lit que les modules qu'il connaît ; les autres sont ignorés.
 */
function sso_setlymusic_roles_modules(array $membre): array
{
    $roles = [];
    foreach (appartenances_membre((int) $membre['id']) as $ligne) {
        if ($ligne['statut'] === 'accepte' && $ligne['type'] !== 'administration') {
            $roles[(string) $ligne['slug']] = (string) $ligne['role'];
        }
    }
    return $roles;
}

/**
 * Construit l'adresse de redirection vers SetlyMusic, avec un jeton
 * signé qui identifie le membre et expire après quelques secondes.
 *
 * @param array       $membre   La ligne de la table membres d'Ekklesia.
 * @param string|null $redirect La page à ouvrir après connexion côté SetlyMusic.
 */

// function sso_setlymusic_url_membre(array $membre, ?string $redirect = null): string
// {
//     $c = sso_setlymusic_config();

//     $payload = [
//         'sub'    => (string) $membre['id'],
//         'email'  => $membre['email'],
//         'prenom' => $membre['prenom'],
//         'nom'    => $membre['nom'],
//         'role'   => est_admin($membre) ? 'admin' : 'membre',
//         'iat'    => time(),
//         'exp'    => time() + (int) $c['duree_jeton'],
//         'jti'    => bin2hex(random_bytes(16)),   // anti-replay
//     ];

//     $header = sso_setlymusic_base64url(
//         json_encode(['alg' => 'HS256', 'typ' => 'JWT'], JSON_UNESCAPED_UNICODE)
//     );
//     $body = sso_setlymusic_base64url(
//         json_encode($payload, JSON_UNESCAPED_UNICODE)
//     );
//     $signature = sso_setlymusic_base64url(
//         hash_hmac('sha256', $header . '.' . $body, $c['sso_secret'], true)
//     );

//     $token = $header . '.' . $body . '.' . $signature;
//     $redirect = $redirect ?? ($c['page_par_defaut'] ?? '/evenements.php');

//     return rtrim($c['url_base'], '/')
//          . '/sso-login.php?token=' . urlencode($token)
//          . '&redirect=' . urlencode($redirect);
// }

function sso_setlymusic_url_membre(array $membre, ?string $redirect = null): string
{
    $c = sso_setlymusic_config();

    $payload = [
        'sub'             => (string) $membre['id'],
        'email'           => $membre['email'],
        'prenom'          => $membre['prenom'],
        'nom'             => $membre['nom'],
        'telephone'       => $membre['telephone'] ?? null,       // ← nouveau : utile côté SetlyMusic
        'role'            => est_admin($membre) ? 'admin' : 'membre',
        'roles_modules'   => sso_setlymusic_roles_modules($membre), // ← rôles par service
        'communaute_code' => $c['communaute_code'],              // ← nouveau : pour création
        'iat'             => time(),
        'exp'             => time() + (int) $c['duree_jeton'],
        'jti'             => bin2hex(random_bytes(16)),
    ];

    $header = sso_setlymusic_base64url(
        json_encode(['alg' => 'HS256', 'typ' => 'JWT'], JSON_UNESCAPED_UNICODE)
    );
    $body = sso_setlymusic_base64url(
        json_encode($payload, JSON_UNESCAPED_UNICODE)
    );
    $signature = sso_setlymusic_base64url(
        hash_hmac('sha256', $header . '.' . $body, $c['sso_secret'], true)
    );

    $token = $header . '.' . $body . '.' . $signature;
    $redirect = $redirect ?? ($c['page_par_defaut'] ?? '/evenements.php');

    return rtrim($c['url_base'], '/')
         . '/sso-login.php?token=' . urlencode($token)
         . '&redirect=' . urlencode($redirect);
}
