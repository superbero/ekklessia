<?php
declare(strict_types=1);

// ============================================================
// LES EMAILS : un seul endroit pour en envoyer (décision de Shirel : par la
// boîte contact@ d'Infomaniak). Toutes les briques passent par envoyer_email().
//
// Deux modes, réglés dans config/email.php (jamais versionné) :
//   'fichier' : rien ne part, l'email est enregistré dans stockage/emails/ et
//               la page /emails (admins) le montre. Pour le Mac : MAMP ne sait pas envoyer.
//   'smtp'    : l'email part par le serveur d'envoi d'Infomaniak (SMTP), comme
//               depuis une application de messagerie.
//
// Un envoi raté n'est jamais silencieux (leçon n°3 de Setly, et la raison
// probable des emails Brevo jamais reçus) : la fonction renvoie le message
// d'erreur du serveur, et il est écrit dans le journal du site.
// ============================================================

/**
 * Les réglages d'envoi (config/email.php). Lève une erreur claire s'ils manquent.
 */
function config_email(): array
{
    static $config = null;
    if ($config === null) {
        $fichier = RACINE . '/config/email.php';
        if (!is_file($fichier)) {
            throw new RuntimeException('config/email.php manque : copier config/email.exemple.php et le remplir');
        }
        $config = require $fichier;
    }
    return $config;
}

/**
 * L'adresse du site, pour les liens dans les emails. Toujours celle de
 * config/app.php : jamais celle envoyée par le navigateur, qu'un pirate
 * pourrait falsifier pour détourner un lien « mot de passe oublié ».
 * Seule exception, sur le Mac de développement : http://localhost:8888.
 */
function adresse_du_site(): string
{
    $hote = $_SERVER['HTTP_HOST'] ?? '';
    if (APP_DEBUG && preg_match('/^(localhost|127\.0\.0\.1)(:\d+)?$/', $hote)) {
        return 'http://' . $hote;
    }
    return rtrim(APP_URL, '/');
}

/**
 * Envoie un email fabriqué à partir d'un template de templates/emails/.
 * Ex : envoyer_email('marie@…', 'Ton compte est validé', 'compte-valide', ['prenom' => 'Marie'])
 * Une brique passe le chemin complet de son propre template (ex. la newsletter de Publications).
 * Avec $variables['lien_desinscription'] (newsletter) : le pied de l'email propose de se
 * désinscrire, et l'en-tête « List-Unsubscribe » fait apparaître « Se désinscrire » dans Gmail.
 * Renvoie true, ou le message d'erreur (à montrer à la personne qui a déclenché l'envoi).
 */
function envoyer_email(string $destinataire, string $sujet, string $template, array $variables = []): true|string
{
    if (!filter_var($destinataire, FILTER_VALIDATE_EMAIL)) {
        return 'Adresse email invalide : ' . $destinataire;
    }
    $config = config_email();

    // Un nom simple : templates/emails/{nom}.php ; un chemin complet : le template d'une brique
    $fichier = str_contains($template, '/') ? $template : DOSSIER_TEMPLATES . '/emails/' . $template . '.php';
    $contenu = rendre_template($fichier, $variables);
    $desinscription = $variables['lien_desinscription'] ?? null;
    $html = rendre_template(DOSSIER_TEMPLATES . '/emails/mise-en-page.php',
        ['sujet' => $sujet, 'contenu' => $contenu, 'lien_desinscription' => $desinscription]);
    $texte = email_en_texte($contenu) . ($desinscription ? "\n\n--\nSe désinscrire : " . $desinscription : '');
    $en_plus = $desinscription ? ['List-Unsubscribe: <' . $desinscription . '>'] : [];

    $resultat = ($config['mode'] ?? 'fichier') === 'smtp'
        ? smtp_envoyer($config, $destinataire, email_composer($config, $destinataire, $sujet, $html, $texte, $en_plus))
        : email_enregistrer($destinataire, $sujet, $html, $texte);

    if ($resultat !== true) {
        error_log("Email « $sujet » non envoyé à $destinataire : $resultat");
        return 'L\'email n\'a pas pu partir (' . $resultat . ').';
    }
    return true;
}

/**
 * La version texte d'un email (pour les messageries qui n'affichent pas le HTML) :
 * les liens deviennent « texte : adresse », les balises disparaissent.
 */
function email_en_texte(string $html): string
{
    $texte = preg_replace('#<a\s[^>]*href="([^"]+)"[^>]*>(.*?)</a>#is', '$2 : $1', $html);
    $texte = preg_replace('#<br\s*/?>|</p>|</h1>|</h2>|</div>#i', "\n", $texte);
    $texte = html_entity_decode(strip_tags($texte), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $texte = preg_replace('/[ \t]+/', ' ', $texte);
    return trim(preg_replace("/\n\s*\n\s*/", "\n\n", $texte));
}

/**
 * Le message complet, prêt à partir : en-têtes, puis la version texte et la
 * version HTML (« multipart/alternative » : la messagerie choisit).
 * Lignes en \r\n, comme l'exige la norme des emails.
 */
function email_composer(array $config, string $destinataire, string $sujet, string $html, string $texte, array $en_plus = []): string
{
    $frontiere = 'ekklesia-' . bin2hex(random_bytes(12));
    $domaine = substr(strrchr($config['expediteur'], '@') ?: '@ekklesia', 1);

    $entetes = [
        'Date: ' . date(DATE_RFC2822),
        'From: ' . mb_encode_mimeheader($config['nom_expediteur'], 'UTF-8', 'B') . ' <' . $config['expediteur'] . '>',
        'To: <' . $destinataire . '>',
        'Subject: ' . mb_encode_mimeheader($sujet, 'UTF-8', 'B'),
        'Message-ID: <' . bin2hex(random_bytes(16)) . '@' . $domaine . '>',
        'MIME-Version: 1.0',
        'Content-Type: multipart/alternative; boundary="' . $frontiere . '"',
        ...$en_plus,
    ];
    $partie = fn(string $type, string $corps) => '--' . $frontiere . "\r\n"
        . 'Content-Type: ' . $type . '; charset=UTF-8' . "\r\n"
        . "Content-Transfer-Encoding: base64\r\n\r\n"
        . rtrim(chunk_split(base64_encode($corps), 76, "\r\n")) . "\r\n";

    return implode("\r\n", $entetes) . "\r\n\r\n"
        . $partie('text/plain', $texte)
        . $partie('text/html', $html)
        . '--' . $frontiere . "--\r\n";
}

/**
 * Envoie le message par le serveur SMTP d'Infomaniak (connexion chiffrée).
 * Chaque réponse du serveur est vérifiée : au premier refus, on s'arrête et
 * on renvoie sa réponse exacte (ex. « 535 mot de passe incorrect »).
 */
function smtp_envoyer(array $config, string $destinataire, string $message): true|string
{
    $contexte = stream_context_create(['ssl' => ['verify_peer' => true, 'verify_peer_name' => true]]);
    $flux = @stream_socket_client('ssl://' . $config['hote'] . ':' . $config['port'], $numero, $erreur, 15, STREAM_CLIENT_CONNECT, $contexte);
    if ($flux === false) {
        return 'connexion impossible au serveur d\'envoi : ' . $erreur;
    }
    stream_set_timeout($flux, 15);

    // Une réponse du serveur peut tenir sur plusieurs lignes (« 250-… » puis « 250 … »)
    $lire = function () use ($flux): array {
        $reponse = '';
        while (($ligne = fgets($flux, 515)) !== false) {
            $reponse .= $ligne;
            if (strlen($ligne) < 4 || $ligne[3] === ' ') {
                break;
            }
        }
        return [(int) substr($reponse, 0, 3), trim($reponse)];
    };
    $dire = function (string $commande, array $attendus) use ($flux, $lire): void {
        if (fwrite($flux, $commande . "\r\n") === false) {
            throw new RuntimeException('écriture impossible vers le serveur d\'envoi');
        }
        [$code, $texte] = $lire();
        if (!in_array($code, $attendus, true)) {
            throw new RuntimeException($texte !== '' ? $texte : 'pas de réponse du serveur d\'envoi');
        }
    };

    try {
        [$code, $texte] = $lire();
        if ($code !== 220) {
            throw new RuntimeException($texte);
        }
        $dire('EHLO ' . (parse_url(APP_URL, PHP_URL_HOST) ?: 'localhost'), [250]);
        $dire('AUTH LOGIN', [334]);
        $dire(base64_encode($config['utilisateur']), [334]);
        $dire(base64_encode($config['mot_de_passe']), [235]);
        $dire('MAIL FROM:<' . $config['expediteur'] . '>', [250]);
        $dire('RCPT TO:<' . $destinataire . '>', [250, 251]);
        $dire('DATA', [354]);
        // Une ligne qui commence par un point en est doublée (sinon elle terminerait le message)
        $dire(preg_replace('/^\./m', '..', $message) . "\r\n.", [250]);
        $dire('QUIT', [221]);
    } catch (RuntimeException $refus) {
        fclose($flux);
        return 'refusé par le serveur d\'envoi : ' . $refus->getMessage();
    }
    fclose($flux);
    return true;
}

// ------------------------------------------------------------
// Mode « fichier » (Mac de développement)
// ------------------------------------------------------------

function dossier_emails(): string
{
    $dossier = DOSSIER_STOCKAGE . '/emails';
    if (!is_dir($dossier) && !mkdir($dossier, 0770, true) && !is_dir($dossier)) {
        throw new RuntimeException('Impossible de créer le dossier ' . $dossier);
    }
    return $dossier;
}

/**
 * Enregistre l'email au lieu de l'envoyer. Renvoie true, ou l'erreur d'écriture.
 */
function email_enregistrer(string $destinataire, string $sujet, string $html, string $texte): true|string
{
    $nom = date('Ymd-His') . '-' . bin2hex(random_bytes(4)) . '.json';
    $donnees = json_encode(['a' => $destinataire, 'sujet' => $sujet, 'le' => date('Y-m-d H:i:s'), 'html' => $html, 'texte' => $texte],
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if (file_put_contents(dossier_emails() . '/' . $nom, $donnees) === false) {
        return 'écriture impossible dans stockage/emails';
    }
    return true;
}

/**
 * Les emails enregistrés, du plus récent au plus ancien : [nom de fichier => email].
 */
function emails_enregistres(int $limite = 50): array
{
    $fichiers = glob(dossier_emails() . '/*.json') ?: [];
    rsort($fichiers);
    $emails = [];
    foreach (array_slice($fichiers, 0, $limite) as $fichier) {
        $email = json_decode((string) file_get_contents($fichier), true);
        if (is_array($email)) {
            $emails[basename($fichier)] = $email;
        }
    }
    return $emails;
}
