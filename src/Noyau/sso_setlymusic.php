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

// ============================================================
// Webhook SetlyMusic → Ekklesia (Phase 2).
// ============================================================

function sso_setlymusic_traiter_evenement_setly(array $événement): bool
{
    $type = (string) ($événement['type'] ?? '');
    sso_setlymusic_log('Webhook Setly reçu : type=' . $type . ' données=' . json_encode($événement, JSON_UNESCAPED_UNICODE));

    $traité = match ($type) {
        'culte_cree'             => sso_setlymusic_webhook_culte_cree($événement),
        'culte_modifie'          => sso_setlymusic_webhook_culte_modifie($événement),
        'culte_supprime'         => sso_setlymusic_webhook_culte_supprime($événement),
        'membre_ajoute_equipe'   => sso_setlymusic_webhook_membre_equipe($événement, true),
        'membre_retire_equipe'   => sso_setlymusic_webhook_membre_equipe($événement, false),
        default                  => false,
    };

    if ($traité) {
        sso_setlymusic_log('Webhook Setly traité : type=' . $type);
    } else {
        sso_setlymusic_log('Webhook Setly ignoré (type inconnu) : type=' . $type);
    }
    return $traité;
}

/** Culte créé dans Setly → crée un événement dans le calendrier Ekklesia. */
function sso_setlymusic_webhook_culte_cree(array $événement): bool
{
    if (!function_exists('calendrier_enregistrer_evenement')) {
        charger_brique('calendrier');
    }
    if (!function_exists('calendrier_enregistrer_evenement')) {
        sso_setlymusic_log('Webhook culte_cree : brique calendrier non chargée.');
        return false;
    }

    $module = module_par_slug((string) reglage('service_louange', ''));
    if ($module === null) {
        sso_setlymusic_log('Webhook culte_cree : module Louange introuvable.');
        return false;
    }

    $admin = membre_par_role('admin');
    if ($admin === null) {
        sso_setlymusic_log('Webhook culte_cree : aucun admin trouvé pour créer l\'événement.');
        return false;
    }

    $saisie = [
        'titre'       => (string) ($événement['titre'] ?? 'Culte Setly'),
        'date_debut'  => (string) ($événement['date_debut'] ?? ''),
        'date_fin'    => (string) ($événement['date_fin'] ?? ''),
        'heure_debut' => (string) ($événement['heure_debut'] ?? ''),
        'heure_fin'   => (string) ($événement['heure_fin'] ?? ''),
        'lieu'        => (string) ($événement['lieu'] ?? ''),
        'description' => (string) ($événement['description'] ?? ''),
        'public'      => !empty($événement['public']),
        'habituel'    => !empty($événement['habituel']),
    ];

    $résultat = calendrier_enregistrer_evenement(null, $saisie, (int) $admin['id']);
    if (is_array($résultat)) {
        sso_setlymusic_log('Webhook culte_cree : erreurs de validation : ' . json_encode($résultat, JSON_UNESCAPED_UNICODE));
        return false;
    }

    $evenementId = (int) $résultat;
    $setlyId = isset($événement['setly_id']) ? (int) $événement['setly_id'] : null;
    if ($setlyId !== null) {
        base()->prepare('UPDATE evenements SET setly_id = ? WHERE id = ?')->execute([$setlyId, $evenementId]);
        sso_setlymusic_log('Webhook culte_cree : événement id=' . $evenementId . ' lié à setly_id=' . $setlyId);
    }

    return true;
}

/** Culte modifié dans Setly → met à jour l'événement Ekklesia correspondant. */
function sso_setlymusic_webhook_culte_modifie(array $événement): bool
{
    $setlyId = isset($événement['setly_id']) ? (int) $événement['setly_id'] : null;
    if ($setlyId === null) {
        sso_setlymusic_log('Webhook culte_modifie : setly_id manquant.');
        return false;
    }

    $req = base()->prepare('SELECT id FROM evenements WHERE setly_id = ?');
    $req->execute([$setlyId]);
    $ligne = $req->fetch();
    if ($ligne === false) {
        sso_setlymusic_log('Webhook culte_modifie : aucun événement Ekklesia pour setly_id=' . $setlyId);
        return false;
    }

    if (!function_exists('calendrier_enregistrer_evenement')) {
        charger_brique('calendrier');
    }
    if (!function_exists('calendrier_enregistrer_evenement')) {
        sso_setlymusic_log('Webhook culte_modifie : brique calendrier non chargée.');
        return false;
    }

    $admin = membre_par_role('admin');
    if ($admin === null) {
        sso_setlymusic_log('Webhook culte_modifie : aucun admin trouvé.');
        return false;
    }

    $saisie = [
        'titre'       => (string) ($événement['titre'] ?? 'Culte Setly'),
        'date_debut'  => (string) ($événement['date_debut'] ?? ''),
        'date_fin'    => (string) ($événement['date_fin'] ?? ''),
        'heure_debut' => (string) ($événement['heure_debut'] ?? ''),
        'heure_fin'   => (string) ($événement['heure_fin'] ?? ''),
        'lieu'        => (string) ($événement['lieu'] ?? ''),
        'description' => (string) ($événement['description'] ?? ''),
        'public'      => !empty($événement['public']),
        'habituel'    => !empty($événement['habituel']),
    ];

    $résultat = calendrier_enregistrer_evenement((int) $ligne['id'], $saisie, (int) $admin['id']);
    if (is_array($résultat)) {
        sso_setlymusic_log('Webhook culte_modifie : erreurs : ' . json_encode($résultat, JSON_UNESCAPED_UNICODE));
        return false;
    }

    sso_setlymusic_log('Webhook culte_modifie : événement id=' . $ligne['id'] . ' (setly_id=' . $setlyId . ') mis à jour.');
    return true;
}

/** Culte supprimé dans Setly → supprime l'événement Ekklesia correspondant. */
function sso_setlymusic_webhook_culte_supprime(array $événement): bool
{
    $setlyId = isset($événement['setly_id']) ? (int) $événement['setly_id'] : null;
    if ($setlyId === null) {
        sso_setlymusic_log('Webhook culte_supprime : setly_id manquant.');
        return false;
    }

    $req = base()->prepare('SELECT id FROM evenements WHERE setly_id = ?');
    $req->execute([$setlyId]);
    $ligne = $req->fetch();
    if ($ligne === false) {
        sso_setlymusic_log('Webhook culte_supprime : aucun événement Ekklesia pour setly_id=' . $setlyId);
        return false;
    }

    if (!function_exists('calendrier_supprimer_evenement')) {
        charger_brique('calendrier');
    }
    calendrier_supprimer_evenement((int) $ligne['id']);

    sso_setlymusic_log('Webhook culte_supprime : événement id=' . $ligne['id'] . ' (setly_id=' . $setlyId . ') supprimé.');
    return true;
}

/** Membre ajouté/retiré d'une équipe dans Setly → met à jour les compétences Planning. */
function sso_setlymusic_webhook_membre_equipe(array $événement, bool $ajouter): bool
{
    $membreId = isset($événement['membre_id']) ? (int) $événement['membre_id'] : null;
    $posteId  = isset($événement['poste_id']) ? (int) $événement['poste_id'] : null;
    if ($membreId === null || $posteId === null) {
        sso_setlymusic_log('Webhook membre_equipe : membre_id ou poste_id manquant.');
        return false;
    }

    // Vérifie que le poste appartient au module Louange (sécurité)
    $module = module_par_slug((string) reglage('service_louange', ''));
    if ($module === null) {
        sso_setlymusic_log('Webhook membre_equipe : module Louange introuvable.');
        return false;
    }
    $req = base()->prepare('SELECT id FROM planning_postes WHERE id = ? AND module_id = ?');
    $req->execute([$posteId, (int) $module['id']]);
    if ($req->fetch() === false) {
        sso_setlymusic_log('Webhook membre_equipe : poste id=' . $posteId . ' n\'appartient pas au module Louange.');
        return false;
    }

    if ($ajouter) {
        base()->prepare('INSERT IGNORE INTO planning_competences (poste_id, membre_id) VALUES (?, ?)')
            ->execute([$posteId, $membreId]);
        sso_setlymusic_log('Webhook membre_ajoute_equipe : membre id=' . $membreId . ' → poste id=' . $posteId);
    } else {
        base()->prepare('DELETE FROM planning_competences WHERE poste_id = ? AND membre_id = ?')
            ->execute([$posteId, $membreId]);
        sso_setlymusic_log('Webhook membre_retire_equipe : membre id=' . $membreId . ' ← poste id=' . $posteId);
    }

    return true;
}

/** Trouve le premier membre ayant le rôle 'admin' (pour créer des événements depuis le webhook). */
function membre_par_role(string $role): ?array
{
    if ($role === 'admin') {
        // Les admins ne sont pas enregistrés dans module_membres pour le module
        // Administration : ils sont calculés (est_admin = 1 dans la table membres).
        $req = base()->prepare(
            "SELECT * FROM membres WHERE statut = 'actif' AND est_admin = 1 ORDER BY id LIMIT 1"
        );
        $req->execute([]);
    } else {
        $req = base()->prepare(
            'SELECT m.* FROM membres m
             JOIN module_membres mm ON mm.membre_id = m.id
             JOIN modules md ON md.id = mm.module_id
             WHERE m.statut = ? AND mm.role = ? AND md.slug = ?
             ORDER BY m.id LIMIT 1'
        );
        $req->execute(['actif', $role, 'administration']);
    }
    $resultat = $req->fetch();
    return $resultat === false ? null : $resultat;
}

/**
 * Notifie SetlyMusic qu'un membre a déclaré ou retiré des indisponibilités.
 * Setly peut alors ne plus le proposer aux postes ces jours-là.
 * En cas d'échec, l'indisponibilité Ekklesia n'est pas bloquée : on écrit un log.
 *
 * @param string $date_debut Premier jour d'indisponibilité (YYYY-MM-DD)
 * @param string $date_fin   Dernier jour d'indisponibilité (YYYY-MM-DD)
 * @param bool   $ajouter    true = déclaration, false = retrait
 */
function sso_setlymusic_notifier_indisponibilite(int $membre_id, string $date_debut, string $date_fin, bool $ajouter): void
{
    $c = sso_setlymusic_config();
    $urlBase = rtrim((string) ($c['url_base'] ?? ''), '/');
    $secret  = (string) ($c['sync_secret'] ?? '');
    if ($urlBase === '' || $secret === '' || str_starts_with($secret, 'CHANGER')) {
        return; // pas de notification si Setly n'est pas configuré
    }

    $url = $urlBase . '/indisponibilites_ekklesia.php';
    $donnees = http_build_query([
        'ekklesia_id' => $membre_id,
        'date_debut'  => $date_debut,
        'date_fin'    => $date_fin,
        'action'      => $ajouter ? 'ajouter' : 'supprimer',
    ]);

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
        sso_setlymusic_log('Échec notification indisponibilité Setly : membre id=' . $membre_id . ' action=' . ($ajouter ? 'ajouter' : 'supprimer'));
        return;
    }
    $reponse = json_decode($resultat, true);
    if (!is_array($reponse) || ($reponse['succes'] ?? false) !== true) {
        sso_setlymusic_log('Réponse Setly inattendue (indisponibilité membre id=' . $membre_id . ') : ' . $resultat);
    }
}
