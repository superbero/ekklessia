<?php
declare(strict_types=1);

// ============================================================
// Brique Publications : la logique (requêtes, droits, mise en forme).
// Les pages n'écrivent pas de SQL : tout passe par ici.
// ============================================================

const PUBLICATIONS_LONGUEUR_TITRE = 200;
const PUBLICATIONS_LONGUEUR_TEXTE = 100000;
const PUBLICATIONS_TAILLE_IMAGE_MO = 10;
// Seules les vraies images passent (type lu dans le contenu, pas dans le nom) :
// un SVG pourrait contenir du code, il est donc refusé.
const PUBLICATIONS_TYPES_IMAGES = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
// Adresses du blog déjà prises par des pages : un article ne peut pas s'appeler ainsi
const PUBLICATIONS_ADRESSES_RESERVEES = ['image'];

const PUBLICATIONS_ETATS = [
    'brouillon'  => 'Brouillon',
    'en_attente' => 'En attente de publication',
    'publie'     => 'Publié',
];

// Programmer : au plus un an à l'avance
const PUBLICATIONS_PROGRAMMATION_MAX_JOURS = 366;

/**
 * Un article programmé est « publié » avec une date dans le futur : le blog ne
 * le montre qu'une fois cette date passée. Pas besoin de tâche planifiée sur
 * le serveur (impossible à régler simplement sur l'hébergement mutualisé).
 */
function publications_est_programme(array $article): bool
{
    return $article['etat'] === 'publie' && $article['publie_le'] !== null && strtotime($article['publie_le']) > time();
}

/**
 * L'état lisible : « Programmé pour le … » plutôt que « Publié » quand la date n'est pas arrivée.
 */
function publications_etat_lisible(array $article): string
{
    if (publications_est_programme($article)) {
        return 'Programmé pour le ' . date_longue($article['publie_le']) . ' à ' . heure_courte(date('H:i', strtotime($article['publie_le'])));
    }
    return PUBLICATIONS_ETATS[$article['etat']];
}

// ------------------------------------------------------------
// Droits
// ------------------------------------------------------------

/**
 * Publier est réservé au responsable du module (décision de Shirel) :
 * un admin qui n'est pas responsable de Média ne publie pas.
 */
function publications_peut_publier(array $membre, array $module): bool
{
    return role_dans_module($membre, $module) === 'responsable';
}

/**
 * Qui voit un article dans le module ?
 * Publié : tout le monde. Brouillon : son auteur seulement.
 * En attente : son auteur, le responsable et les admins.
 */
function publications_peut_lire(array $membre, array $module, array $article): bool
{
    $auteur = (int) $article['auteur_id'] === (int) $membre['id'];
    return match ($article['etat']) {
        'publie'     => true,
        'brouillon'  => $auteur,
        'en_attente' => $auteur || publications_peut_publier($membre, $module) || est_admin($membre),
    };
}

/**
 * Qui modifie (ou supprime) un article ?
 * Pas encore publié : son auteur, et le responsable quand il lui a été envoyé.
 * Publié : le responsable et les admins seulement.
 */
function publications_peut_modifier(array $membre, array $module, array $article): bool
{
    $auteur = (int) $article['auteur_id'] === (int) $membre['id'];
    $responsable = publications_peut_publier($membre, $module);
    return match ($article['etat']) {
        'brouillon'  => $auteur,
        'en_attente' => $auteur || $responsable,
        'publie'     => $responsable || est_admin($membre),
    };
}

// ------------------------------------------------------------
// Lire
// ------------------------------------------------------------

const PUBLICATIONS_SELECT = "SELECT p.*, CONCAT(a.prenom, ' ', a.nom) AS auteur
    FROM publications p LEFT JOIN membres a ON a.id = p.auteur_id";

function publications_trouver(int $module_id, int $id): ?array
{
    $req = base()->prepare(PUBLICATIONS_SELECT . ' WHERE p.module_id = ? AND p.id = ?');
    $req->execute([$module_id, $id]);
    return $req->fetch() ?: null;
}

/**
 * La page d'accueil de la brique : ce qui attend le responsable,
 * les articles pas encore publiés de la personne, et ceux en ligne.
 */
function publications_lister(int $module_id, array $membre, bool $responsable): array
{
    $a_publier = [];
    if ($responsable) {
        $req = base()->prepare(PUBLICATIONS_SELECT . " WHERE p.module_id = ? AND p.etat = 'en_attente' ORDER BY p.envoye_le");
        $req->execute([$module_id]);
        $a_publier = $req->fetchAll();
    }

    // Les miens pas encore publiés (ceux en attente sont déjà dans « À publier » pour le responsable)
    $req = base()->prepare(PUBLICATIONS_SELECT . " WHERE p.module_id = ? AND p.auteur_id = ? AND p.etat <> 'publie'"
        . ($responsable ? " AND p.etat = 'brouillon'" : '') . ' ORDER BY COALESCE(p.modifie_le, p.cree_le) DESC');
    $req->execute([$module_id, $membre['id']]);
    $miens = $req->fetchAll();

    $req = base()->prepare(PUBLICATIONS_SELECT . " WHERE p.module_id = ? AND p.etat = 'publie' AND p.publie_le > NOW() ORDER BY p.publie_le");
    $req->execute([$module_id]);
    $programmes = $req->fetchAll();

    $req = base()->prepare(PUBLICATIONS_SELECT . " WHERE p.module_id = ? AND p.etat = 'publie' AND p.publie_le <= NOW() ORDER BY p.publie_le DESC");
    $req->execute([$module_id]);

    return ['a_publier' => $a_publier, 'miens' => $miens, 'programmes' => $programmes, 'publies' => $req->fetchAll()];
}

function publications_nombre_a_publier(int $module_id): int
{
    $req = base()->prepare("SELECT COUNT(*) FROM publications WHERE module_id = ? AND etat = 'en_attente'");
    $req->execute([$module_id]);
    return (int) $req->fetchColumn();
}

/**
 * Les articles du blog public, les plus récents d'abord.
 */
function publications_du_blog(): array
{
    return base()->query(PUBLICATIONS_SELECT . " WHERE p.etat = 'publie' AND p.publie_le <= NOW() ORDER BY p.publie_le DESC")->fetchAll();
}

function publications_par_adresse(string $slug): ?array
{
    $req = base()->prepare(PUBLICATIONS_SELECT . " WHERE p.slug = ? AND p.etat = 'publie' AND p.publie_le <= NOW()");
    $req->execute([$slug]);
    return $req->fetch() ?: null;
}

// ------------------------------------------------------------
// Écrire
// ------------------------------------------------------------

/**
 * Un nouvel article commence comme brouillon vide : il a tout de suite un
 * numéro, ce qui permet d'y insérer des images avant le premier enregistrement.
 * Au passage, on jette les brouillons restés vides de la personne.
 */
function publications_creer_brouillon(int $module_id, int $auteur_id): int
{
    base()->prepare(
        "DELETE p FROM publications p
         WHERE p.module_id = ? AND p.auteur_id = ? AND p.etat = 'brouillon' AND p.titre = '' AND p.texte = ''
           AND NOT EXISTS (SELECT 1 FROM publications_images i WHERE i.publication_id = p.id)"
    )->execute([$module_id, $auteur_id]);

    base()->prepare("INSERT INTO publications (module_id, auteur_id, texte) VALUES (?, ?, '')")
          ->execute([$module_id, $auteur_id]);
    return (int) base()->lastInsertId();
}

/**
 * Enregistre le titre et le texte. Renvoie true ou un message d'erreur.
 */
function publications_enregistrer(int $module_id, int $id, string $titre, string $texte): true|string
{
    if (mb_strlen($titre) > PUBLICATIONS_LONGUEUR_TITRE) {
        return 'Le titre est trop long (' . PUBLICATIONS_LONGUEUR_TITRE . ' caractères maximum).';
    }
    if (mb_strlen($texte) > PUBLICATIONS_LONGUEUR_TEXTE) {
        return 'Le texte est trop long.';
    }
    base()->prepare('UPDATE publications SET titre = ?, texte = ?, modifie_le = NOW() WHERE module_id = ? AND id = ?')
          ->execute([$titre, str_replace("\r\n", "\n", $texte), $module_id, $id]);
    return true;
}

/**
 * Un article ne part pas sans titre ni texte.
 */
function publications_erreur_incomplet(array $article): ?string
{
    if (trim($article['titre']) === '') {
        return 'Donne un titre à l\'article.';
    }
    if (trim($article['texte']) === '') {
        return 'L\'article est vide.';
    }
    return null;
}

/**
 * Passe un article d'un état à l'autre. Renvoie true ou un message d'erreur.
 *   envoyer  : brouillon → en attente (l'auteur l'envoie au responsable)
 *   publier  : brouillon ou en attente → publié (le responsable)
 *   renvoyer : en attente → brouillon (le responsable le rend à l'auteur)
 *   programmer : comme publier, mais à la date $quand ('AAAA-MM-JJTHH:MM') ;
 *                aussi pour changer la date d'un article déjà programmé
 *   retirer  : publié (ou programmé) → en attente (retiré du blog, pas effacé)
 */
function publications_changer_etat(int $module_id, int $id, string $action, int $par, string $quand = ''): true|string
{
    $article = publications_trouver($module_id, $id);
    if ($article === null) {
        return 'Article introuvable.';
    }
    $programme = publications_est_programme($article);
    $depart = ['envoyer' => ['brouillon'], 'publier' => ['brouillon', 'en_attente'], 'programmer' => ['brouillon', 'en_attente'],
               'renvoyer' => ['en_attente'], 'retirer' => ['publie']][$action] ?? null;
    // Un article programmé peut être publié tout de suite, ou changer de date
    $possible = $depart !== null && (in_array($article['etat'], $depart, true)
        || ($programme && in_array($action, ['publier', 'programmer'], true)));
    if (!$possible) {
        return 'Cette action n\'est pas possible pour cet article.';
    }
    if (in_array($action, ['envoyer', 'publier', 'programmer'], true) && ($erreur = publications_erreur_incomplet($article))) {
        return $erreur;
    }
    if ($action === 'programmer') {
        $moment = DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $quand);
        if ($moment === false) {
            return 'Choisis le jour et l\'heure de publication.';
        }
        if ($moment <= new DateTimeImmutable()) {
            return 'Cette date est déjà passée : choisis un moment à venir, ou publie tout de suite.';
        }
        if ($moment > new DateTimeImmutable('+' . PUBLICATIONS_PROGRAMMATION_MAX_JOURS . ' days')) {
            return 'On ne peut pas programmer plus d\'un an à l\'avance.';
        }
    }

    $base = base();
    match ($action) {
        'envoyer'  => $base->prepare("UPDATE publications SET etat = 'en_attente', envoye_le = NOW() WHERE id = ?")->execute([$id]),
        'renvoyer' => $base->prepare("UPDATE publications SET etat = 'brouillon' WHERE id = ?")->execute([$id]),
        'retirer'  => $base->prepare("UPDATE publications SET etat = 'en_attente', envoye_le = NOW() WHERE id = ?")->execute([$id]),
        // L'adresse et la date de première publication sont gardées si l'article revient
        // (sauf un article programmé publié plus tôt : il prend la date d'aujourd'hui)
        'publier'  => $base->prepare(
            "UPDATE publications SET etat = 'publie', slug = COALESCE(slug, ?),
                    publie_le = IF(publie_le IS NULL OR publie_le > NOW(), NOW(), publie_le), publie_par = ?
             WHERE id = ?"
        )->execute([$article['slug'] ?? publications_nouvelle_adresse($article['titre']), $par, $id]),
        'programmer' => $base->prepare(
            "UPDATE publications SET etat = 'publie', slug = COALESCE(slug, ?), publie_le = ?, publie_par = ? WHERE id = ?"
        )->execute([$article['slug'] ?? publications_nouvelle_adresse($article['titre']), $moment->format('Y-m-d H:i:s'), $par, $id]),
    };
    return true;
}

/**
 * L'adresse d'un article sur le blog, tirée de son titre : « Baptêmes du 12 mai »
 * → /blog/baptemes-du-12-mai (avec -2, -3… si elle est déjà prise).
 */
function publications_nouvelle_adresse(string $titre): string
{
    $base_slug = fabriquer_slug($titre, 70, 'article');
    $slug = $base_slug;
    $numero = 2;
    $req = base()->prepare('SELECT 1 FROM publications WHERE slug = ?');
    while (true) {
        $req->execute([$slug]);
        if ($req->fetchColumn() === false && !in_array($slug, PUBLICATIONS_ADRESSES_RESERVEES, true)) {
            return $slug;
        }
        $slug = $base_slug . '-' . $numero++;
    }
}

/**
 * Supprime un article et ses images (le disque d'abord : sans la ligne en
 * base, on ne saurait plus quels fichiers effacer).
 */
function publications_supprimer(int $module_id, int $id): void
{
    $req = base()->prepare(
        'SELECT i.nom_stockage FROM publications_images i JOIN publications p ON p.id = i.publication_id
         WHERE p.module_id = ? AND p.id = ?'
    );
    $req->execute([$module_id, $id]);
    foreach ($req->fetchAll(PDO::FETCH_COLUMN) as $nom_stockage) {
        publications_effacer_image_du_disque($nom_stockage);
    }
    base()->prepare('DELETE FROM publications WHERE module_id = ? AND id = ?')->execute([$module_id, $id]);
}

// ------------------------------------------------------------
// Images insérées dans le texte
// ------------------------------------------------------------

function publications_chemin_image(string $nom_stockage): string
{
    $dossier = DOSSIER_STOCKAGE . '/publications';
    if (!is_dir($dossier) && !mkdir($dossier, 0750, true) && !is_dir($dossier)) {
        throw new RuntimeException('Impossible de créer le dossier ' . $dossier);
    }
    return $dossier . '/' . $nom_stockage;
}

function publications_effacer_image_du_disque(string $nom_stockage): void
{
    $chemin = publications_chemin_image($nom_stockage);
    if (is_file($chemin) && !unlink($chemin)) {
        throw new RuntimeException('Impossible d\'effacer l\'image ' . $nom_stockage);
    }
}

/**
 * Range une image envoyée depuis le formulaire d'écriture.
 * Renvoie son numéro, ou un message d'erreur.
 */
function publications_recevoir_image(int $publication_id, int $membre_id, array $envoi): int|string
{
    $erreur = $envoi['error'] ?? UPLOAD_ERR_NO_FILE;
    if (in_array($erreur, [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)
        || ($erreur === UPLOAD_ERR_OK && $envoi['size'] > PUBLICATIONS_TAILLE_IMAGE_MO * 1024 * 1024)) {
        return 'Image trop lourde (' . PUBLICATIONS_TAILLE_IMAGE_MO . ' Mo maximum).';
    }
    if ($erreur !== UPLOAD_ERR_OK || !is_uploaded_file($envoi['tmp_name'] ?? '')) {
        return 'L\'image n\'est pas arrivée.';
    }
    $type = (new finfo(FILEINFO_MIME_TYPE))->file($envoi['tmp_name']);
    if (!in_array($type, PUBLICATIONS_TYPES_IMAGES, true)) {
        return 'Ce n\'est pas une image (JPEG, PNG, GIF ou WebP).';
    }

    $nom_stockage = bin2hex(random_bytes(20));
    if (!move_uploaded_file($envoi['tmp_name'], publications_chemin_image($nom_stockage))) {
        return 'L\'image n\'a pas pu être enregistrée sur le serveur.';
    }
    base()->prepare('INSERT INTO publications_images (publication_id, nom_stockage, type_mime, depose_par) VALUES (?, ?, ?, ?)')
          ->execute([$publication_id, $nom_stockage, $type, $membre_id]);
    return (int) base()->lastInsertId();
}

/**
 * Une image avec ce qu'il faut pour décider qui peut la voir.
 */
function publications_image(int $id): ?array
{
    $req = base()->prepare(
        'SELECT i.*, p.module_id, p.etat, p.auteur_id, p.publie_le
         FROM publications_images i JOIN publications p ON p.id = i.publication_id WHERE i.id = ?'
    );
    $req->execute([$id]);
    return $req->fetch() ?: null;
}

/**
 * Peut-on afficher cette image ? Celle d'un article publié : tout le monde,
 * visiteurs compris. Sinon : seulement qui peut lire l'article dans le module.
 */
function publications_image_visible(array $image, ?array $membre): bool
{
    if ($image['etat'] === 'publie' && strtotime($image['publie_le']) <= time()) {
        return true;
    }
    if ($membre === null || $membre['statut'] !== 'actif') {
        return false;
    }
    $req = base()->prepare('SELECT id, nom, slug, type FROM modules WHERE id = ?');
    $req->execute([$image['module_id']]);
    $module = $req->fetch();
    return $module !== false && a_le_niveau($membre, $module, 'membre') && publications_peut_lire($membre, $module, $image);
}

/**
 * Les numéros des images d'un article : seules celles-là s'affichent dans son
 * texte (on ne peut pas faire apparaître l'image d'un autre brouillon).
 */
function publications_images_de(int $publication_id): array
{
    $req = base()->prepare('SELECT id FROM publications_images WHERE publication_id = ?');
    $req->execute([$publication_id]);
    return array_map('intval', $req->fetchAll(PDO::FETCH_COLUMN));
}

// ------------------------------------------------------------
// Mise en forme : le texte tapé → HTML
// Marques comprises (celles que pose la barre d'outils) :
//   **gras**   *italique*   ## Intertitre   - puce   [texte](https://…)
//   ![image](12) seule sur sa ligne   ·   une ligne vide = nouveau paragraphe
// Tout est échappé AVANT d'ajouter nos balises : un auteur ne peut pas glisser
// de HTML ni de script dans un article.
// ------------------------------------------------------------

function publications_en_html(array $article): string
{
    $images = publications_images_de((int) $article['id']);
    $html = '';
    $paragraphe = [];
    $puces = [];

    $vider = function () use (&$html, &$paragraphe, &$puces): void {
        if ($paragraphe) {
            $html .= '<p>' . implode('<br>', array_map('publications_en_ligne', $paragraphe)) . "</p>\n";
            $paragraphe = [];
        }
        if ($puces) {
            $html .= '<ul>' . implode('', array_map(fn($p) => '<li>' . publications_en_ligne($p) . '</li>', $puces)) . "</ul>\n";
            $puces = [];
        }
    };

    foreach (explode("\n", str_replace("\r\n", "\n", $article['texte'])) as $ligne) {
        $ligne = rtrim($ligne);
        if (trim($ligne) === '') {
            $vider();
        } elseif (preg_match('/^##\s+(.+)$/u', $ligne, $m)) {
            $vider();
            $html .= '<h2>' . publications_en_ligne($m[1]) . "</h2>\n";
        } elseif (preg_match('/^!\[[^\]]*\]\((\d+)\)$/', trim($ligne), $m)) {
            $vider();
            if (in_array((int) $m[1], $images, true)) {
                $html .= '<figure class="image-article"><img src="/blog/image?id=' . (int) $m[1] . '" alt="" loading="lazy"></figure>' . "\n";
            }
        } elseif (preg_match('/^[-•]\s+(.+)$/u', $ligne, $m)) {
            if ($paragraphe) {
                $vider();   // une liste qui suit un paragraphe (les puces sont vides à ce moment-là)
            }
            $puces[] = $m[1];
        } else {
            if ($puces) {
                $vider();
            }
            $paragraphe[] = $ligne;
        }
    }
    $vider();
    return $html;
}

/**
 * Le gras, l'italique et les liens d'une ligne, après échappement.
 */
function publications_en_ligne(string $texte): string
{
    $html = e($texte);
    // Liens : seulement http(s), pour qu'un lien ne puisse pas lancer de script
    $html = preg_replace(
        '#\[([^\]]+)\]\((https?://[^\s)]+)\)#u',
        '<a href="$2" target="_blank" rel="noopener nofollow">$1</a>',
        $html
    );
    $html = preg_replace('/\*\*(?=\S)(.+?)(?<=\S)\*\*/u', '<strong>$1</strong>', $html);
    $html = preg_replace('/(?<![*\w])\*(?=\S)(.+?)(?<=\S)\*(?![*\w])/u', '<em>$1</em>', $html);
    return $html;
}

/**
 * Le début d'un article, sans ses marques, pour la liste du blog.
 */
function publications_extrait(string $texte, int $longueur = 220): string
{
    $texte = preg_replace('/^!\[[^\]]*\]\(\d+\)\s*$/m', '', $texte);
    $texte = preg_replace('/^(##\s+|[-•]\s+)/mu', '', $texte);
    $texte = preg_replace('#\[([^\]]+)\]\(https?://[^\s)]+\)#u', '$1', $texte);
    $texte = str_replace('*', '', $texte);
    $texte = trim(preg_replace('/\s+/u', ' ', $texte));
    return mb_strlen($texte) > $longueur ? rtrim(mb_substr($texte, 0, $longueur)) . '…' : $texte;
}

// ------------------------------------------------------------
// Prise : Tableau de bord (le responsable voit ce qui l'attend)
// ------------------------------------------------------------

function publications_bloc_tableau_de_bord(array $membre, array $modules): ?array
{
    $lignes = [];
    foreach ($modules as $module) {
        if (!publications_peut_publier($membre, $module)) {
            continue;
        }
        $nombre = publications_nombre_a_publier((int) $module['id']);
        if ($nombre > 0) {
            $lignes[] = ['module' => $module, 'nombre' => $nombre];
        }
    }
    if ($lignes === []) {
        return null;
    }
    return [
        'titre'   => 'Articles à publier',
        'contenu' => rendre_template_brique('publications', 'tableau-de-bord', ['lignes' => $lignes]),
    ];
}

// ------------------------------------------------------------
// Prise : le dernier article, sur l'accueil du site public
// ------------------------------------------------------------

function publications_dernier_article(): ?array
{
    $article = publications_du_blog()[0] ?? null;
    if ($article === null) {
        return null;
    }
    return [
        'titre'   => $article['titre'],
        'adresse' => '/blog/' . $article['slug'],
        'date'    => $article['publie_le'],
        'extrait' => publications_extrait($article['texte'], 260),
        'auteur'  => $article['auteur'],
    ];
}

// ------------------------------------------------------------
// Newsletter : chaque article publié part par email aux abonnés
// (visiteurs compris). Inscription confirmée par email, désinscription
// en un clic qui efface l'adresse (RGPD). Les envois partent par paquets,
// par le robot (prise « robot ») : jamais pendant qu'une personne attend.
// ------------------------------------------------------------

const PUBLICATIONS_ENVOIS_PAR_PASSAGE  = 40;   // emails au plus à chaque passage du robot (10 min)
const PUBLICATIONS_JOURS_POUR_CONFIRMER = 7;   // ensuite, une inscription pas confirmée est effacée
const PUBLICATIONS_TENTATIVES_MAX       = 3;   // un email qui échoue 3 fois est abandonné

/**
 * Inscrit une adresse : elle reçoit un email pour confirmer. Ne dit jamais
 * si l'adresse était déjà inscrite (la page affiche toujours le même message).
 * Une adresse ne reçoit pas plus d'un email de confirmation toutes les 10 minutes.
 */
function publications_inscrire_newsletter(string $email): void
{
    $req = base()->prepare('SELECT * FROM publications_abonnes WHERE email = ?');
    $req->execute([$email]);
    $abonne = $req->fetch();

    if ($abonne && $abonne['confirme_le'] !== null) {
        return;   // déjà inscrit et confirmé : rien à faire
    }
    if ($abonne && $abonne['confirmation_envoyee_le'] !== null && strtotime($abonne['confirmation_envoyee_le']) > time() - 600) {
        return;   // un email de confirmation vient déjà de partir
    }
    if (!$abonne) {
        $jeton = bin2hex(random_bytes(32));
        base()->prepare('INSERT INTO publications_abonnes (email, jeton, cree_le) VALUES (?, ?, NOW())')->execute([$email, $jeton]);
        $abonne = ['id' => (int) base()->lastInsertId(), 'jeton' => $jeton];
    }

    $envoi = envoyer_email($email, 'Confirme ton inscription aux nouveaux articles',
        DOSSIER_BRIQUES . '/publications/templates/email-confirmer.php', [
            'lien'  => adresse_du_site() . '/newsletter/confirmer?jeton=' . $abonne['jeton'],
            'jours' => PUBLICATIONS_JOURS_POUR_CONFIRMER,
        ]);
    if ($envoi === true) {
        base()->prepare('UPDATE publications_abonnes SET confirmation_envoyee_le = NOW() WHERE id = ?')->execute([$abonne['id']]);
    }
}

function publications_abonne_par_jeton(string $jeton): ?array
{
    if (!preg_match('/^[0-9a-f]{64}$/', $jeton)) {
        return null;
    }
    $req = base()->prepare('SELECT * FROM publications_abonnes WHERE jeton = ?');
    $req->execute([$jeton]);
    return $req->fetch() ?: null;
}

function publications_confirmer_abonne(int $abonne_id): void
{
    base()->prepare('UPDATE publications_abonnes SET confirme_le = COALESCE(confirme_le, NOW()) WHERE id = ?')->execute([$abonne_id]);
}

/**
 * Désinscrit : l'adresse est effacée, avec ses envois en attente (rien n'est gardé).
 */
function publications_desinscrire(int $abonne_id): void
{
    base()->prepare('DELETE FROM publications_abonnes WHERE id = ?')->execute([$abonne_id]);
}

function publications_nombre_abonnes(): int
{
    return (int) base()->query('SELECT COUNT(*) FROM publications_abonnes WHERE confirme_le IS NOT NULL')->fetchColumn();
}

/**
 * « Envoyer aux abonnés » : se règle tant que la newsletter de l'article n'est pas partie.
 */
function publications_regler_newsletter(int $module_id, int $id, bool $envoyer): true|string
{
    $article = publications_trouver($module_id, $id);
    if ($article === null) {
        return 'Article introuvable.';
    }
    if ($article['newsletter_prepare_le'] !== null) {
        return 'La newsletter de cet article est déjà partie.';
    }
    base()->prepare('UPDATE publications SET newsletter = ? WHERE id = ? AND module_id = ?')->execute([$envoyer ? 1 : 0, $id, $module_id]);
    return true;
}

/**
 * Où en est la newsletter d'un article : ['total' => n, 'envoyes' => n, 'echecs' => n].
 */
function publications_etat_newsletter(int $publication_id): array
{
    $req = base()->prepare(
        'SELECT COUNT(*) AS total, SUM(envoye_le IS NOT NULL) AS envoyes,
                SUM(envoye_le IS NULL AND tentatives >= ' . PUBLICATIONS_TENTATIVES_MAX . ') AS echecs
         FROM publications_envois WHERE publication_id = ?'
    );
    $req->execute([$publication_id]);
    return array_map('intval', $req->fetch());
}

/**
 * Prise « formulaire_newsletter » : le formulaire, pour l'accueil du site public.
 */
function publications_formulaire_newsletter(string $retour): string
{
    return rendre_template_brique('publications', 'newsletter-formulaire', ['retour' => $retour]);
}

/**
 * Prise « robot » (toutes les 10 minutes) :
 *   1. un article vient de paraître (publié, ou date de programmation passée) :
 *      on prépare un envoi par abonné confirmé ;
 *   2. un article retiré du blog avant la fin : ses envois en attente sont annulés ;
 *   3. on envoie un paquet d'emails (pas tous d'un coup : limites d'Infomaniak) ;
 *   4. on efface les inscriptions jamais confirmées.
 * Renvoie un court compte rendu, ou null s'il n'y avait rien à faire.
 */
function publications_robot(): ?string
{
    $base = base();
    $compte_rendu = [];

    $parus = $base->query(
        "SELECT id, titre, newsletter FROM publications
         WHERE etat = 'publie' AND publie_le <= NOW() AND newsletter_prepare_le IS NULL"
    )->fetchAll();
    foreach ($parus as $article) {
        if ($article['newsletter']) {
            $base->prepare(
                'INSERT IGNORE INTO publications_envois (publication_id, abonne_id)
                 SELECT ?, id FROM publications_abonnes WHERE confirme_le IS NOT NULL'
            )->execute([$article['id']]);
        }
        $base->prepare('UPDATE publications SET newsletter_prepare_le = NOW() WHERE id = ?')->execute([$article['id']]);
        $compte_rendu[] = $article['newsletter'] ? '« ' . $article['titre'] . ' » : envoi préparé' : '« ' . $article['titre'] . ' » : pas envoyé (case décochée)';
    }

    $annules = $base->exec(
        "DELETE e FROM publications_envois e JOIN publications p ON p.id = e.publication_id
         WHERE e.envoye_le IS NULL AND (p.etat <> 'publie' OR p.publie_le > NOW())"
    );
    if ($annules > 0) {
        $compte_rendu[] = "$annules envoi(s) annulé(s) : article retiré du blog";
    }

    $a_envoyer = $base->query(
        'SELECT e.id, a.email, a.jeton, p.titre, p.slug, p.texte, p.publie_le
         FROM publications_envois e
         JOIN publications_abonnes a ON a.id = e.abonne_id
         JOIN publications p ON p.id = e.publication_id
         WHERE e.envoye_le IS NULL AND e.tentatives < ' . PUBLICATIONS_TENTATIVES_MAX . '
         ORDER BY e.id LIMIT ' . PUBLICATIONS_ENVOIS_PAR_PASSAGE
    )->fetchAll();
    $envoyes = $echecs = 0;
    foreach ($a_envoyer as $envoi) {
        $resultat = envoyer_email($envoi['email'], $envoi['titre'], DOSSIER_BRIQUES . '/publications/templates/email-nouvel-article.php', [
            'titre'               => $envoi['titre'],
            'date'                => $envoi['publie_le'],
            'extrait'             => publications_extrait($envoi['texte'], 320),
            'lien'                => adresse_du_site() . '/blog/' . $envoi['slug'],
            'lien_desinscription' => adresse_du_site() . '/newsletter/desinscrire?jeton=' . $envoi['jeton'],
        ]);
        if ($resultat === true) {
            $base->prepare('UPDATE publications_envois SET envoye_le = NOW(), erreur = NULL WHERE id = ?')->execute([$envoi['id']]);
            $envoyes++;
        } else {
            $base->prepare('UPDATE publications_envois SET tentatives = tentatives + 1, erreur = ? WHERE id = ?')
                 ->execute([mb_substr($resultat, 0, 255), $envoi['id']]);
            $echecs++;
        }
    }
    if ($envoyes || $echecs) {
        $compte_rendu[] = "$envoyes email(s) envoyé(s)" . ($echecs ? ", $echecs échec(s) (nouvel essai au prochain passage)" : '');
    }

    $oublies = $base->exec(
        'DELETE FROM publications_abonnes WHERE confirme_le IS NULL AND cree_le < NOW() - INTERVAL ' . PUBLICATIONS_JOURS_POUR_CONFIRMER . ' DAY'
    );
    if ($oublies > 0) {
        $compte_rendu[] = "$oublies inscription(s) jamais confirmée(s) effacée(s)";
    }

    return $compte_rendu ? 'Newsletter : ' . implode(' ; ', $compte_rendu) . '.' : null;
}
