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

/** Vérifie que les secrets SSO ne sont pas les valeurs par défaut de l'exemple. */
function sso_setlymusic_config_valide(): bool
{
    $c = sso_setlymusic_config();
    $sso = (string) ($c['sso_secret'] ?? '');
    $sync = (string) ($c['sync_secret'] ?? '');
    return $sso !== '' && $sync !== ''
        && !str_starts_with($sso, 'CHANGER')
        && !str_starts_with($sync, 'CHANGER');
}

/** Écrit une ligne de log SSO dans stockage/logs/sso.log (pour le débogage en prod). */
function sso_setlymusic_log(string $message): void
{
    $dossier = DOSSIER_STOCKAGE . '/logs';
    if (!is_dir($dossier) && !mkdir($dossier, 0770, true) && !is_dir($dossier)) {
        return; // le log n'est pas critique : on ne fait pas échouer le SSO à cause de ça
    }
    $ligne = date('Y-m-d H:i:s') . ' ' . $message . "\n";
    file_put_contents($dossier . '/sso.log', $ligne, FILE_APPEND | LOCK_EX);
}

/** Notifie SetlyMusic qu'un membre Ekklesia a été supprimé.
 * Setly supprime alors le compte Setly lié (shadow account SSO) et son lien sso_liens.
 * En cas d'échec (Setly indisponible, réseau…), la suppression Ekklesia n'est pas bloquée :
 * on écrit un log et on retourne silencieusement.
 */
function sso_setlymusic_notifier_suppression(int $membre_id): void
{
    $c = sso_setlymusic_config();
    $urlBase = rtrim((string) ($c['url_base'] ?? ''), '/');
    $secret  = (string) ($c['sync_secret'] ?? '');
    if ($urlBase === '' || $secret === '' || str_starts_with($secret, 'CHANGER')) {
        return; // pas de notification si Setly n'est pas configuré
    }

    $url = $urlBase . '/supprimer_membre_ekklesia.php';
    $donnees = http_build_query(['ekklesia_id' => $membre_id]);

    $contexte = stream_context_create([
        'http' => [
            'method'  => 'POST',
            'header'  => "Content-Type: application/x-www-form-urlencoded\r\n"
                       . "X-Sync-Token: $secret\r\n"
                       . "Timeout: 5\r\n",
            'content' => $donnees,
            'timeout' => 5,
        ],
    ]);

    $resultat = @file_get_contents($url, false, $contexte);
    if ($resultat === false) {
        sso_setlymusic_log('Échec notification suppression Setly : membre id=' . $membre_id);
        return;
    }
    $reponse = json_decode($resultat, true);
    if (!is_array($reponse) || ($reponse['succes'] ?? false) !== true) {
        sso_setlymusic_log('Réponse Setly inattendue (suppression membre id=' . $membre_id . ') : ' . $resultat);
    }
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

    if (!sso_setlymusic_config_valide()) {
        sso_setlymusic_log('SSO bloqué : secrets non configurés (membre id=' . (int) $membre['id'] . ')');
        throw new RuntimeException('SSO SetlyMusic non configuré : config/setlymusic.php contient encore les valeurs par défaut.');
    }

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

    sso_setlymusic_log('SSO généré pour membre id=' . (int) $membre['id'] . ' (' . $membre['email'] . ')');

    return rtrim($c['url_base'], '/')
         . '/sso-login.php?token=' . urlencode($token)
         . '&redirect=' . urlencode($redirect);
}
