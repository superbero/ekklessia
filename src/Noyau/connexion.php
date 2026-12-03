<?php
declare(strict_types=1);

// ============================================================
// Connexion, déconnexion et « rester connecté 30 jours ».
//
// Rester connecté (méthode sélecteur + jeton, cadrage section 6) :
//   - à la connexion, on crée un sélecteur (pour retrouver la ligne en base)
//     et un jeton secret dont on ne garde que l'empreinte en base ;
//   - le cookie contient « sélecteur:jeton » ;
//   - quand la session du navigateur a disparu (navigateur fermé, téléphone
//     éteint), le cookie permet de reconnecter la personne sans mot de passe ;
//   - le jeton est remplacé à chaque utilisation : un cookie volé devient
//     inutilisable dès que la vraie personne revient.
// ============================================================

const COOKIE_SOUVENIR = 'ekklesia_souvenir';
const DUREE_SOUVENIR  = 30 * 24 * 3600;   // 30 jours, en secondes
const ECHECS_MAX      = 5;                // tentatives ratées avant blocage
const DUREE_BLOCAGE   = 15;               // minutes

/**
 * Renvoie le membre connecté (ligne de la table membres), ou null.
 *
 * On relit la base au lieu de tout garder dans la session :
 * si un admin supprime un compte ou retire un droit, ça s'applique
 * tout de suite, pas seulement à la prochaine connexion.
 */
function membre_connecte(): ?array
{
    // static : on ne lit la base qu'une fois par page, même si la
    // fonction est appelée dix fois (menu, droits, page...)
    static $membre = false;

    if ($membre === false || ($membre === null && isset($_SESSION['membre_id']))) {
        $membre = null;

        // Plus de session (navigateur fermé...) mais un cookie « rester connecté » ?
        if (!isset($_SESSION['membre_id'])) {
            reconnecter_par_cookie();
        }

        $id = $_SESSION['membre_id'] ?? null;
        if (is_int($id)) {
            $req = base()->prepare(
                'SELECT id, prenom, nom, email, telephone, est_admin, statut
                 FROM membres WHERE id = ?'
            );
            $req->execute([$id]);
            $membre = $req->fetch() ?: null;

            if ($membre === null) {
                // Le compte a été supprimé pendant la visite : on oublie la session
                unset($_SESSION['membre_id']);
            }
        }
    }

    return $membre;
}

/**
 * Enregistre dans la session que ce membre est connecté,
 * et crée le cookie « rester connecté » si demandé.
 */
function ouvrir_session(int $membre_id, bool $rester_connecte = false): void
{
    // Nouveau numéro de session à chaque connexion : si quelqu'un avait
    // réussi à imposer un numéro de session avant (« fixation de session »),
    // il ne vaut plus rien une fois la personne connectée.
    session_regenerate_id(true);
    $_SESSION['membre_id'] = $membre_id;

    if ($rester_connecte) {
        creer_souvenir($membre_id);
    }

    // Les lignes « rester connecté » expirées ne servent plus à rien
    base()->exec('DELETE FROM sessions_persistantes WHERE expire_le < NOW()');
}

/**
 * Déconnecte : vide la session, supprime la ligne « rester connecté »
 * en base et le cookie.
 */
function fermer_session(): void
{
    $souvenir = lire_cookie_souvenir();
    if ($souvenir !== null) {
        $req = base()->prepare('DELETE FROM sessions_persistantes WHERE selecteur = ?');
        $req->execute([$souvenir['selecteur']]);
    }
    effacer_cookie_souvenir();

    $_SESSION = [];
    session_regenerate_id(true);
}

// ------------------------------------------------------------
// Rester connecté
// ------------------------------------------------------------

function creer_souvenir(int $membre_id): void
{
    $selecteur = bin2hex(random_bytes(16));   // 32 caractères
    $jeton     = bin2hex(random_bytes(32));   // 64 caractères, jamais stocké tel quel

    $req = base()->prepare(
        'INSERT INTO sessions_persistantes (membre_id, selecteur, jeton_hash, expire_le)
         VALUES (?, ?, ?, ?)'
    );
    $req->execute([$membre_id, $selecteur, hash('sha256', $jeton), date('Y-m-d H:i:s', time() + DUREE_SOUVENIR)]);

    poser_cookie_souvenir($selecteur . ':' . $jeton);
}

/**
 * Essaie de reconnecter la personne grâce à son cookie.
 * En cas de problème (cookie abîmé, expiré, jeton faux), on efface le cookie.
 */
function reconnecter_par_cookie(): void
{
    $souvenir = lire_cookie_souvenir();
    if ($souvenir === null) {
        return;
    }

    $req = base()->prepare(
        'SELECT id, membre_id, jeton_hash FROM sessions_persistantes
         WHERE selecteur = ? AND expire_le > NOW()'
    );
    $req->execute([$souvenir['selecteur']]);
    $ligne = $req->fetch();

    // hash_equals compare en temps constant (on ne peut pas deviner le jeton
    // en mesurant le temps de réponse)
    if (!$ligne || !hash_equals($ligne['jeton_hash'], hash('sha256', $souvenir['jeton']))) {
        if ($ligne) {
            // Bon sélecteur mais mauvais jeton : cookie probablement volé
            // puis déjà utilisé. On supprime cette ligne par précaution.
            base()->prepare('DELETE FROM sessions_persistantes WHERE id = ?')->execute([$ligne['id']]);
        }
        effacer_cookie_souvenir();
        return;
    }

    // Jeton valable : on le remplace par un nouveau (et on repousse l'expiration)
    $nouveau_jeton = bin2hex(random_bytes(32));
    base()->prepare(
        'UPDATE sessions_persistantes SET jeton_hash = ?, expire_le = ? WHERE id = ?'
    )->execute([hash('sha256', $nouveau_jeton), date('Y-m-d H:i:s', time() + DUREE_SOUVENIR), $ligne['id']]);
    poser_cookie_souvenir($souvenir['selecteur'] . ':' . $nouveau_jeton);

    session_regenerate_id(true);
    $_SESSION['membre_id'] = (int) $ligne['membre_id'];
}

/**
 * Lit et vérifie le format du cookie. Renvoie ['selecteur' => ..., 'jeton' => ...] ou null.
 */
function lire_cookie_souvenir(): ?array
{
    $valeur = $_COOKIE[COOKIE_SOUVENIR] ?? '';
    if (!is_string($valeur) || !preg_match('/^([a-f0-9]{32}):([a-f0-9]{64})$/', $valeur, $m)) {
        return null;
    }
    return ['selecteur' => $m[1], 'jeton' => $m[2]];
}

function poser_cookie_souvenir(string $valeur): void
{
    setcookie(COOKIE_SOUVENIR, $valeur, [
        'expires'  => time() + DUREE_SOUVENIR,
        'path'     => '/',
        'secure'   => !empty($_SERVER['HTTPS']), // HTTPS seulement quand on est en HTTPS
        'httponly' => true,                      // illisible en JavaScript
        'samesite' => 'Lax',                     // pas envoyé depuis un autre site
    ]);
    $_COOKIE[COOKIE_SOUVENIR] = $valeur;
}

function effacer_cookie_souvenir(): void
{
    // Un cookie expiré dans le passé est supprimé par le navigateur
    setcookie(COOKIE_SOUVENIR, '', [
        'expires'  => time() - 3600,
        'path'     => '/',
        'secure'   => !empty($_SERVER['HTTPS']),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    unset($_COOKIE[COOKIE_SOUVENIR]);
}

/**
 * Supprime toutes les sessions « rester connecté » d'un membre, sauf celle
 * de cet appareil. Utilisé après un changement de mot de passe : si quelqu'un
 * d'autre était connecté avec l'ancien, il est déconnecté.
 */
function fermer_autres_souvenirs(int $membre_id): void
{
    $souvenir = lire_cookie_souvenir();
    $req = base()->prepare('DELETE FROM sessions_persistantes WHERE membre_id = ? AND selecteur <> ?');
    $req->execute([$membre_id, $souvenir['selecteur'] ?? '']);
}

// ------------------------------------------------------------
// Vérification du mot de passe et anti-force brute
// ------------------------------------------------------------

/**
 * Vérifie email + mot de passe. Renvoie l'id du membre, ou null si c'est faux.
 * Ne dit jamais lequel des deux est faux.
 */
function verifier_identifiants(string $email, string $mot_de_passe): ?int
{
    $req = base()->prepare('SELECT id, mot_de_passe FROM membres WHERE email = ?');
    $req->execute([$email]);
    $ligne = $req->fetch();

    if (!$ligne) {
        // On fait quand même un calcul de vérification : sinon la réponse
        // serait plus rapide pour un email inconnu, ce qui le trahirait.
        // (empreinte d'un mot de passe bidon, de même coût que les vraies)
        password_verify($mot_de_passe, '$2y$12$GzteLDE.bTZRQc84VXD9vONihrlGkdHBzl/mi.AEQTNTFO4HamfVm');
        return null;
    }

    if (!password_verify($mot_de_passe, $ligne['mot_de_passe'])) {
        return null;
    }

    // Si PHP recommande un hachage plus solide qu'à l'époque, on en profite
    if (password_needs_rehash($ligne['mot_de_passe'], PASSWORD_DEFAULT)) {
        base()->prepare('UPDATE membres SET mot_de_passe = ? WHERE id = ?')
              ->execute([password_hash($mot_de_passe, PASSWORD_DEFAULT), $ligne['id']]);
    }

    return (int) $ligne['id'];
}

/**
 * Le mot de passe actuel du membre est-il bon ? (redemandé dans Mon compte)
 */
function mot_de_passe_correct(int $membre_id, string $mot_de_passe): bool
{
    $req = base()->prepare('SELECT mot_de_passe FROM membres WHERE id = ?');
    $req->execute([$membre_id]);
    $hash = $req->fetchColumn();
    return is_string($hash) && password_verify($mot_de_passe, $hash);
}

function email_bloque(string $email): bool
{
    $req = base()->prepare(
        'SELECT COUNT(*) FROM tentatives_connexion
         WHERE email = ? AND tentee_le > NOW() - INTERVAL ' . DUREE_BLOCAGE . ' MINUTE'
    );
    $req->execute([$email]);
    return (int) $req->fetchColumn() >= ECHECS_MAX;
}

function noter_echec(string $email): void
{
    base()->prepare('INSERT INTO tentatives_connexion (email, ip) VALUES (?, ?)')
          ->execute([$email, $_SERVER['REMOTE_ADDR'] ?? '']);
    // Ménage : au-delà d'un jour, ces lignes ne servent plus
    base()->exec('DELETE FROM tentatives_connexion WHERE tentee_le < NOW() - INTERVAL 1 DAY');
}

function effacer_echecs(string $email): void
{
    base()->prepare('DELETE FROM tentatives_connexion WHERE email = ?')->execute([$email]);
}

// ------------------------------------------------------------
// Mot de passe oublié
// Un lien secret envoyé par email, valable 1 heure et une seule fois.
// On ne dit jamais si l'adresse a un compte : la page affiche toujours le
// même message, pour ne pas renseigner un curieux.
// ------------------------------------------------------------

const DUREE_LIEN_MOT_DE_PASSE = 60;   // minutes
const DEMANDES_PAR_HEURE      = 3;    // liens envoyés au plus, par heure et par compte

/**
 * Envoie un lien pour choisir un nouveau mot de passe, si l'adresse a un compte.
 * Ne renvoie rien exprès : la page dit la même chose dans tous les cas.
 * Un envoi raté est quand même écrit dans le journal du site (envoyer_email).
 */
function demander_nouveau_mot_de_passe(string $email): void
{
    $req = base()->prepare('SELECT id, prenom, email FROM membres WHERE email = ?');
    $req->execute([$email]);
    $membre = $req->fetch();
    if (!$membre) {
        return;
    }

    // Pas plus de 3 liens par heure : évite de remplir la boîte de quelqu'un
    $req = base()->prepare('SELECT COUNT(*) FROM jetons_mot_de_passe WHERE membre_id = ? AND cree_le > NOW() - INTERVAL 1 HOUR');
    $req->execute([$membre['id']]);
    if ((int) $req->fetchColumn() >= DEMANDES_PAR_HEURE) {
        return;
    }

    $jeton = bin2hex(random_bytes(32));
    base()->prepare(
        'INSERT INTO jetons_mot_de_passe (membre_id, empreinte, cree_le, expire_le)
         VALUES (?, ?, NOW(), NOW() + INTERVAL ' . DUREE_LIEN_MOT_DE_PASSE . ' MINUTE)'
    )->execute([$membre['id'], hash('sha256', $jeton)]);

    envoyer_email($membre['email'], 'Choisir un nouveau mot de passe', 'mot-de-passe-oublie', [
        'prenom' => $membre['prenom'],
        'lien'   => adresse_du_site() . '/nouveau-mot-de-passe?jeton=' . $jeton,
        'duree'  => DUREE_LIEN_MOT_DE_PASSE,
    ]);
}

/**
 * Le lien est-il encore bon (existe, pas expiré, pas déjà utilisé) ?
 * Renvoie ['jeton_id', 'membre_id', 'prenom', 'email'] ou null.
 */
function lien_mot_de_passe_valable(string $jeton): ?array
{
    if (!preg_match('/^[0-9a-f]{64}$/', $jeton)) {
        return null;
    }
    $req = base()->prepare(
        'SELECT j.id AS jeton_id, m.id AS membre_id, m.prenom, m.email
         FROM jetons_mot_de_passe j JOIN membres m ON m.id = j.membre_id
         WHERE j.empreinte = ? AND j.utilise_le IS NULL AND j.expire_le > NOW()'
    );
    $req->execute([hash('sha256', $jeton)]);
    return $req->fetch() ?: null;
}

/**
 * Enregistre le nouveau mot de passe et « grille » tous les liens du compte.
 * Les appareils restés connectés avec l'ancien mot de passe sont déconnectés :
 * si quelqu'un d'autre était dans le compte, il en sort.
 */
function changer_mot_de_passe_oublie(array $lien, string $mot_de_passe): void
{
    $base = base();
    $base->beginTransaction();
    try {
        modifier_mot_de_passe_membre((int) $lien['membre_id'], $mot_de_passe);
        $base->prepare('UPDATE jetons_mot_de_passe SET utilise_le = NOW() WHERE membre_id = ? AND utilise_le IS NULL')
             ->execute([$lien['membre_id']]);
        $base->prepare('DELETE FROM sessions_persistantes WHERE membre_id = ?')->execute([$lien['membre_id']]);
        $base->commit();
    } catch (Throwable $erreur) {
        $base->rollBack();
        throw $erreur;
    }
    // Les tentatives ratées d'avant ne doivent pas bloquer la connexion qui suit
    effacer_echecs($lien['email']);
}
