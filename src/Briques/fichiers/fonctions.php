<?php
declare(strict_types=1);

// ============================================================
// Logique de la brique Fichiers.
//
// Un « lieu » = un endroit où ranger : le dossier d'un module (ou
// d'« Église de Réveil » si $module est null), éventuellement un de ses
// sous-dossiers. Les fonctions qui touchent aux fichiers d'un module
// reçoivent ce module (ou son id) en premier (règle des briques).
// ============================================================

const FICHIERS_TAILLE_MORCEAU = 5 * 1024 * 1024;   // les gros fichiers arrivent en morceaux de 5 Mo
const FICHIERS_SEUIL_PAR_DEFAUT_MO = 20;
const FICHIERS_LONGUEUR_NOM = 200;
const FICHIERS_LONGUEUR_DOSSIER = 100;

// Ce qui pourrait s'exécuter en l'ouvrant (programmes, pages web, scripts) :
// refusé au dépôt (décision validée par Shirel)
const FICHIERS_EXTENSIONS_INTERDITES = [
    'php', 'php3', 'php4', 'php5', 'php7', 'php8', 'phtml', 'phar', 'cgi', 'pl', 'py', 'rb', 'sh', 'bash',
    'html', 'htm', 'xhtml', 'shtml', 'svg', 'svgz', 'js', 'mjs', 'htaccess', 'htpasswd',
    'exe', 'msi', 'bat', 'cmd', 'com', 'scr', 'vbs', 'ps1', 'jar', 'app', 'dmg', 'apk', 'reg', 'lnk',
];

// Ce que le navigateur peut ouvrir sans danger (sinon : téléchargement)
const FICHIERS_TYPES_OUVRABLES = [
    'application/pdf', 'image/jpeg', 'image/png', 'image/gif', 'image/webp',
    'audio/mpeg', 'audio/mp4', 'audio/x-m4a', 'audio/wav', 'audio/x-wav', 'audio/ogg',
    'video/mp4', 'video/quicktime', 'video/webm', 'text/plain',
];

// ------------------------------------------------------------
// Droits
// ------------------------------------------------------------

/**
 * Peut-on voir le dossier de ce module ? (null = « Église de Réveil » : tous les membres)
 * Le dossier d'un module : ses membres et les admins (décision du plan).
 */
function fichiers_peut_voir(array $membre, ?array $module): bool
{
    return $module === null || est_admin($membre) || role_dans_module($membre, $module) !== null;
}

/**
 * Peut-on gérer le dossier (renommer, supprimer, créer des dossiers) ?
 * « Église de Réveil » et Administration : les admins. Un service : ses
 * responsables et les admins. Un groupe : les admins (décision du plan).
 */
function fichiers_peut_gerer(array $membre, ?array $module): bool
{
    if (est_admin($membre)) {
        return true;
    }
    return $module !== null && $module['type'] === 'service' && role_dans_module($membre, $module) === 'responsable';
}

/**
 * Le module d'un id (0 = « Église de Réveil »). Lève une 404 s'il n'existe pas.
 */
function fichiers_module(int $module_id): ?array
{
    if ($module_id === 0) {
        return null;
    }
    $req = base()->prepare('SELECT id, nom, slug, type, ordre FROM modules WHERE id = ?');
    $req->execute([$module_id]);
    $module = $req->fetch();
    if (!$module) {
        page_erreur(404);
    }
    return $module;
}

/**
 * L'adresse d'un dossier : /fichiers pour « Église de Réveil », /m/{module}/fichiers sinon.
 * Dans Administration, l'onglet Fichiers a plusieurs rubriques : on précise « dossier ».
 */
function fichiers_adresse(?array $module, ?int $dossier_id = null): string
{
    $parametres = [];
    if ($module !== null && $module['type'] === 'administration') {
        $parametres[] = 'vue=dossier';
    }
    if ($dossier_id) {
        $parametres[] = 'dossier=' . $dossier_id;
    }
    $base = $module === null ? '/fichiers' : url_module($module['slug'], 'fichiers');
    return $base . ($parametres ? '?' . implode('&', $parametres) : '');
}

// ------------------------------------------------------------
// Dossiers et contenu
// ------------------------------------------------------------

/**
 * Un sous-dossier, s'il appartient bien à ce lieu (module ou « Église de Réveil »).
 */
function fichiers_dossier(?array $module, int $dossier_id): ?array
{
    $req = base()->prepare('SELECT * FROM fichiers_dossiers WHERE id = ? AND module_id <=> ?');
    $req->execute([$dossier_id, $module['id'] ?? null]);
    return $req->fetch() ?: null;
}

/**
 * Le chemin d'un sous-dossier, du haut vers le bas : [dossier parent, …, dossier].
 */
function fichiers_chemin(?array $dossier): array
{
    $chemin = [];
    $req = base()->prepare('SELECT * FROM fichiers_dossiers WHERE id = ?');
    while ($dossier !== null) {
        array_unshift($chemin, $dossier);
        if ($dossier['parent_id'] === null) {
            break;
        }
        $req->execute([$dossier['parent_id']]);
        $dossier = $req->fetch() ?: null;
    }
    return $chemin;
}

/**
 * Ce que contient un dossier : ses sous-dossiers et ses fichiers.
 * Un fichier en attente n'est visible que par celui qui l'a déposé et par
 * les admins, jusqu'à l'accord d'un admin (décision du plan).
 */
function fichiers_contenu(array $membre, ?array $module, ?int $dossier_id): array
{
    $module_id = $module['id'] ?? null;

    $req = base()->prepare('SELECT * FROM fichiers_dossiers WHERE module_id <=> ? AND parent_id <=> ? ORDER BY nom');
    $req->execute([$module_id, $dossier_id]);
    $dossiers = $req->fetchAll();

    $req = base()->prepare(
        'SELECT f.*, CONCAT(mb.prenom, " ", mb.nom) AS deposant
         FROM fichiers f LEFT JOIN membres mb ON mb.id = f.depose_par
         WHERE f.module_id <=> ? AND f.dossier_id <=> ? AND (f.en_attente = 0 OR ? = 1 OR f.depose_par = ?)
         ORDER BY f.nom'
    );
    $req->execute([$module_id, $dossier_id, est_admin($membre) ? 1 : 0, $membre['id']]);

    return ['dossiers' => $dossiers, 'fichiers' => $req->fetchAll()];
}

/**
 * Les dossiers de modules que la personne voit dans « Église de Réveil » :
 * les modules où la brique Fichiers est cochée et dont elle fait partie
 * (tous pour un admin).
 */
function fichiers_dossiers_de_modules(array $membre): array
{
    $modules = base()->query(
        "SELECT m.id, m.nom, m.slug, m.type FROM modules m
         JOIN module_briques b ON b.module_id = m.id AND b.brique = 'fichiers'
         ORDER BY m.type = 'administration', m.ordre, m.nom"
    )->fetchAll();
    return array_values(array_filter($modules, fn($m) => fichiers_peut_voir($membre, $m)));
}

function fichiers_erreur_nom_dossier(string $nom): ?string
{
    if ($nom === '') {
        return 'Donne un nom au dossier.';
    }
    if (mb_strlen($nom) > FICHIERS_LONGUEUR_DOSSIER) {
        return 'Le nom est trop long (' . FICHIERS_LONGUEUR_DOSSIER . ' caractères maximum).';
    }
    return null;
}

function fichiers_creer_dossier(?array $module, ?int $parent_id, string $nom, int $par): true|string
{
    if ($erreur = fichiers_erreur_nom_dossier($nom)) {
        return $erreur;
    }
    // Le dossier parent vient de l'adresse (?dossier=…) : il doit appartenir
    // au même lieu. Sans ce contrôle, un responsable pourrait accrocher un
    // dossier au dossier d'un autre module (données orphelines, arborescence faussée).
    if ($parent_id !== null && fichiers_dossier($module, $parent_id) === null) {
        return 'Ce dossier n\'existe plus.';
    }
    base()->prepare('INSERT INTO fichiers_dossiers (module_id, parent_id, nom, cree_par) VALUES (?, ?, ?, ?)')
          ->execute([$module['id'] ?? null, $parent_id, $nom, $par]);
    return true;
}

function fichiers_renommer_dossier(?array $module, int $dossier_id, string $nom): true|string
{
    if ($erreur = fichiers_erreur_nom_dossier($nom)) {
        return $erreur;
    }
    if (fichiers_dossier($module, $dossier_id) === null) {
        return 'Ce dossier n\'existe plus.';
    }
    base()->prepare('UPDATE fichiers_dossiers SET nom = ? WHERE id = ?')->execute([$nom, $dossier_id]);
    return true;
}

/**
 * Supprime un dossier et TOUT ce qu'il contient (sous-dossiers et fichiers).
 * Les fichiers sont effacés du disque d'abord : sinon ils resteraient
 * orphelins, invisibles mais occupant la place (leçon n°4).
 */
function fichiers_supprimer_dossier(?array $module, int $dossier_id): true|string
{
    if (fichiers_dossier($module, $dossier_id) === null) {
        return 'Ce dossier n\'existe plus.';
    }

    // Tous les dossiers dessous, en descendant niveau par niveau
    $ids = [$dossier_id];
    $a_explorer = [$dossier_id];
    // Le filtre sur le module est une ceinture de sécurité : même si un
    // dossier se retrouvait rattaché au mauvais endroit, on ne l'efface pas d'ici.
    $req = base()->prepare('SELECT id FROM fichiers_dossiers WHERE parent_id = ? AND module_id <=> ?');
    while ($a_explorer) {
        $req->execute([array_pop($a_explorer), $module['id'] ?? null]);
        foreach ($req->fetchAll(PDO::FETCH_COLUMN) as $enfant) {
            $ids[] = (int) $enfant;
            $a_explorer[] = (int) $enfant;
        }
    }

    $marques = implode(',', array_fill(0, count($ids), '?'));

    // Un dossier qui accueille des fichiers fabriqués (ex. les fichiers d'appel),
    // ou qui en contient un, ne se supprime pas : ces fichiers ne doivent jamais disparaître
    $req = base()->prepare("SELECT nom FROM fichiers_dossiers WHERE id IN ($marques) AND automatique IS NOT NULL LIMIT 1");
    $req->execute($ids);
    $protege = $req->fetchColumn();
    if ($protege !== false) {
        return 'Le dossier « ' . $protege . ' » contient des fichiers qui ne peuvent pas être supprimés (ex. les fichiers d\'appel). Tu peux le renommer ou le déplacer, mais pas le supprimer.';
    }

    $req = base()->prepare("SELECT nom_stockage FROM fichiers WHERE dossier_id IN ($marques)");
    $req->execute($ids);
    foreach ($req->fetchAll(PDO::FETCH_COLUMN) as $nom_stockage) {
        fichiers_effacer_du_disque($nom_stockage);
    }

    // Les sous-dossiers et leurs fichiers partent en cascade
    base()->prepare('DELETE FROM fichiers_dossiers WHERE id = ?')->execute([$dossier_id]);
    return true;
}

// ------------------------------------------------------------
// Fichiers
// ------------------------------------------------------------

/**
 * Un fichier, avec son module (null pour « Église de Réveil »).
 */
function fichiers_fichier(int $fichier_id): ?array
{
    $req = base()->prepare('SELECT * FROM fichiers WHERE id = ?');
    $req->execute([$fichier_id]);
    return $req->fetch() ?: null;
}

/**
 * La personne peut-elle ouvrir ce fichier ? Il faut voir son dossier, et,
 * s'il est en attente, l'avoir déposé ou être admin.
 */
function fichiers_peut_ouvrir(array $membre, array $fichier): bool
{
    $module = $fichier['module_id'] !== null ? fichiers_module((int) $fichier['module_id']) : null;
    if (!fichiers_peut_voir($membre, $module)) {
        return false;
    }
    return !$fichier['en_attente'] || est_admin($membre) || (int) $fichier['depose_par'] === (int) $membre['id'];
}

/**
 * Tous les dossiers d'un lieu, pour choisir où déplacer un fichier :
 * [id => 'Spectacle de Noël / Affiches'], rangés par chemin.
 */
function fichiers_tous_dossiers(?array $module): array
{
    $req = base()->prepare('SELECT id, parent_id, nom FROM fichiers_dossiers WHERE module_id <=> ?');
    $req->execute([$module['id'] ?? null]);
    $dossiers = array_column($req->fetchAll(), null, 'id');

    $chemins = [];
    foreach ($dossiers as $id => $dossier) {
        $morceaux = [$dossier['nom']];
        // On remonte les parents ; la limite évite une boucle infinie si la base était abîmée
        for ($parent = $dossier['parent_id'], $tours = 0; $parent !== null && isset($dossiers[$parent]) && $tours < 50; $tours++) {
            array_unshift($morceaux, $dossiers[$parent]['nom']);
            $parent = $dossiers[$parent]['parent_id'];
        }
        $chemins[(int) $id] = implode(' / ', $morceaux);
    }
    natcasesort($chemins);
    return $chemins;
}

/**
 * Déplace un fichier dans un autre dossier du même lieu (0 = tout en haut).
 * Seulement à l'intérieur du module : un fichier de la Louange ne part pas chez le Média.
 */
function fichiers_deplacer(?array $module, int $fichier_id, int $dossier_cible): true|string
{
    $fichier = fichiers_fichier($fichier_id);
    if ($fichier === null || $fichier['module_id'] !== ($module['id'] ?? null)) {
        return 'Ce fichier n\'existe plus.';
    }
    if ($dossier_cible !== 0 && fichiers_dossier($module, $dossier_cible) === null) {
        return 'Ce dossier n\'existe plus.';
    }
    $req = base()->prepare('UPDATE fichiers SET dossier_id = ? WHERE id = ? AND module_id <=> ?');
    $req->execute([$dossier_cible ?: null, $fichier_id, $module['id'] ?? null]);
    return true;
}

/**
 * Déplace un dossier (avec tout son contenu) dans un autre dossier du même
 * lieu (0 = tout en haut). Jamais dans lui-même ni dans un de ses
 * sous-dossiers : il disparaîtrait de l'arborescence.
 */
function fichiers_deplacer_dossier(?array $module, int $dossier_id, int $cible): true|string
{
    if (fichiers_dossier($module, $dossier_id) === null) {
        return 'Ce dossier n\'existe plus.';
    }
    if ($cible !== 0) {
        $dossier_cible = fichiers_dossier($module, $cible);
        if ($dossier_cible === null) {
            return 'Le dossier de destination n\'existe plus.';
        }
        // On remonte depuis la destination : si on croise le dossier déplacé, c'est un de ses sous-dossiers
        foreach (fichiers_chemin($dossier_cible) as $etape) {
            if ((int) $etape['id'] === $dossier_id) {
                return 'Un dossier ne peut pas aller dans lui-même ni dans un de ses sous-dossiers.';
            }
        }
    }
    $req = base()->prepare('UPDATE fichiers_dossiers SET parent_id = ? WHERE id = ? AND module_id <=> ?');
    $req->execute([$cible ?: null, $dossier_id, $module['id'] ?? null]);
    return true;
}

function fichiers_renommer(?array $module, int $fichier_id, string $nom): true|string
{
    $nom = trim($nom);
    if ($nom === '' || mb_strlen($nom) > FICHIERS_LONGUEUR_NOM) {
        return 'Le nom doit faire entre 1 et ' . FICHIERS_LONGUEUR_NOM . ' caractères.';
    }
    if (fichiers_extension_interdite($nom)) {
        return 'Ce type de fichier n\'est pas accepté.';
    }
    $req = base()->prepare('UPDATE fichiers SET nom = ? WHERE id = ? AND module_id <=> ?');
    $req->execute([$nom, $fichier_id, $module['id'] ?? null]);
    return true;
}

/**
 * Supprime un fichier du lieu en cours (un module, ou « Église de Réveil »
 * si $module est null). Le fichier doit appartenir à ce lieu : un responsable
 * ne peut pas supprimer, en changeant l'id envoyé, un fichier d'un autre
 * service (la page ne vérifie que le droit de gérer SON dossier).
 */
function fichiers_supprimer(?array $module, int $fichier_id): true|string
{
    $fichier = fichiers_fichier($fichier_id);
    if ($fichier === null || !fichiers_est_du_lieu($fichier, $module)) {
        return 'Ce fichier n\'existe plus.';
    }
    return fichiers_effacer_fichier($fichier);
}

/**
 * Suppression depuis Administration › Fichiers › « À vérifier » : un admin
 * y voit les dépôts de TOUS les modules, il doit donc pouvoir les supprimer
 * sans être dans leur dossier. Réservé aux admins par la page.
 */
function fichiers_supprimer_a_verifier(int $fichier_id): true|string
{
    $fichier = fichiers_fichier($fichier_id);
    return $fichier === null ? 'Ce fichier n\'existe plus.' : fichiers_effacer_fichier($fichier);
}

/**
 * Le fichier appartient-il à ce lieu (module, ou racine si $module est null) ?
 */
function fichiers_est_du_lieu(array $fichier, ?array $module): bool
{
    if ($module === null) {
        return $fichier['module_id'] === null;
    }
    return $fichier['module_id'] !== null && (int) $fichier['module_id'] === (int) $module['id'];
}

/**
 * Efface un fichier : du disque d'abord, puis de la base. Si le disque
 * refuse, on s'arrête et on le dit (leçon n°3), pour ne pas laisser un
 * fichier orphelin.
 */
function fichiers_effacer_fichier(array $fichier): true|string
{
    if (!fichiers_effacer_du_disque($fichier['nom_stockage'])) {
        return 'Le fichier n\'a pas pu être effacé du serveur.';
    }
    base()->prepare('DELETE FROM fichiers WHERE id = ?')->execute([$fichier['id']]);
    return true;
}

// ------------------------------------------------------------
// Stockage sur le disque
// ------------------------------------------------------------

/**
 * Un sous-dossier de stockage/ (hors de public/ : jamais accessible par une adresse).
 */
function fichiers_dossier_stockage(string $sous_dossier): string
{
    $chemin = DOSSIER_STOCKAGE . '/' . $sous_dossier;
    if (!is_dir($chemin) && !mkdir($chemin, 0750, true) && !is_dir($chemin)) {
        throw new RuntimeException('Impossible de créer le dossier ' . $chemin);
    }
    return $chemin;
}

function fichiers_chemin_disque(string $nom_stockage): string
{
    return fichiers_dossier_stockage('fichiers') . '/' . $nom_stockage;
}

/**
 * Efface un fichier du disque. Un fichier déjà absent compte comme effacé.
 */
function fichiers_effacer_du_disque(string $nom_stockage): bool
{
    $chemin = fichiers_chemin_disque($nom_stockage);
    return !is_file($chemin) || unlink($chemin);
}

function fichiers_extension_interdite(string $nom): bool
{
    // Toutes les extensions comptent : « photo.php.jpg » contient « php »
    $morceaux = array_slice(explode('.', mb_strtolower($nom)), 1);
    return array_intersect($morceaux, FICHIERS_EXTENSIONS_INTERDITES) !== [];
}

/**
 * Le seuil au-delà duquel un fichier attend l'accord d'un admin, en octets.
 * Modifiable par les admins dans Administration › Fichiers (décision du plan).
 */
function fichiers_seuil_mo(): int
{
    return max(1, (int) parametre('fichiers_seuil_mo', (string) FICHIERS_SEUIL_PAR_DEFAUT_MO));
}

/**
 * Taille lisible : 1 532 000 → « 1,5 Mo ».
 */
function fichiers_taille_lisible(int $octets): string
{
    foreach (['Go' => 1024 ** 3, 'Mo' => 1024 ** 2, 'Ko' => 1024] as $unite => $valeur) {
        if ($octets >= $valeur) {
            return str_replace('.', ',', (string) round($octets / $valeur, 1)) . ' ' . $unite;
        }
    }
    return $octets . ' octets';
}

// ------------------------------------------------------------
// Dépôt
// ------------------------------------------------------------

/**
 * Reçoit un morceau d'un fichier envoyé en plusieurs fois, et le colle à la
 * suite des précédents. Au dernier morceau, renvoie le chemin du fichier
 * complet ; sinon null.
 *
 * Pourquoi en morceaux : l'hébergement refuse les envois trop gros d'un
 * seul coup ; par petits morceaux, même un fichier de plusieurs Go passe
 * (décision de Shirel : aucune taille refusée).
 */
function fichiers_recevoir_morceau(int $membre_id, string $envoi, int $numero, int $total, array $morceau): ?string
{
    if (!preg_match('/^[a-f0-9]{32}$/', $envoi) || $numero < 0 || $total < 1 || $numero >= $total) {
        throw new InvalidArgumentException('Envoi invalide.');
    }
    if (($morceau['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !is_uploaded_file($morceau['tmp_name'])) {
        throw new RuntimeException('Un morceau du fichier n\'est pas arrivé (erreur ' . ($morceau['error'] ?? '?') . ').');
    }
    if ($morceau['size'] > FICHIERS_TAILLE_MORCEAU + 1024) {
        throw new InvalidArgumentException('Morceau trop gros.');
    }

    $dossier = fichiers_dossier_stockage('envois');
    // Le numéro du membre dans le nom : personne ne peut compléter l'envoi d'un autre
    $partiel = $dossier . '/' . $membre_id . '-' . $envoi . '.partiel';

    if ($numero === 0) {
        fichiers_nettoyer_envois_abandonnes($dossier);
        if (is_file($partiel) && !unlink($partiel)) {
            throw new RuntimeException('Impossible de recommencer cet envoi.');
        }
    } elseif (!is_file($partiel)) {
        throw new RuntimeException('Le début de l\'envoi est introuvable : recommence.');
    }

    $morceau_lu = file_get_contents($morceau['tmp_name']);
    if ($morceau_lu === false || file_put_contents($partiel, $morceau_lu, FILE_APPEND | LOCK_EX) === false) {
        throw new RuntimeException('Écriture impossible sur le serveur (espace disque plein ?).');
    }

    return $numero === $total - 1 ? $partiel : null;
}

/**
 * Les envois commencés puis abandonnés (connexion coupée…) depuis plus d'un
 * jour prennent de la place pour rien : on les efface.
 */
function fichiers_nettoyer_envois_abandonnes(string $dossier): void
{
    foreach (glob($dossier . '/*.partiel') ?: [] as $vieux) {
        if (filemtime($vieux) < time() - 86400) {
            @unlink($vieux);
        }
    }
}

/**
 * Range un fichier reçu (complet) dans le dossier choisi.
 * Sous le seuil, le fichier est visible tout de suite, sans vérification.
 * Au-delà, il attend l'accord d'un admin, invisible pour les autres.
 * Les dépôts des admins ne sont jamais vérifiés (décisions de Shirel).
 * Renvoie true ou un message d'erreur.
 */
function fichiers_ranger(array $membre, ?array $module, ?int $dossier_id, string $nom, string $chemin_recu): true|string
{
    $nom = trim(str_replace(['/', '\\', "\0"], '-', $nom));
    if ($nom === '' || mb_strlen($nom) > FICHIERS_LONGUEUR_NOM) {
        @unlink($chemin_recu);
        return 'Nom de fichier invalide.';
    }
    if (fichiers_extension_interdite($nom)) {
        @unlink($chemin_recu);
        return '« ' . $nom . ' » : ce type de fichier n\'est pas accepté (programmes et pages web).';
    }

    // PHP garde en mémoire la taille lue avant le dernier morceau : on la fait relire
    clearstatcache(true, $chemin_recu);
    $taille = filesize($chemin_recu);
    $type = (new finfo(FILEINFO_MIME_TYPE))->file($chemin_recu) ?: 'application/octet-stream';
    $nom_stockage = bin2hex(random_bytes(20));
    if (!rename($chemin_recu, fichiers_chemin_disque($nom_stockage))) {
        @unlink($chemin_recu);
        return 'Le fichier n\'a pas pu être rangé sur le serveur.';
    }

    // Sous le seuil, on dépose librement ; au-dessus, le fichier attend l'accord
    // d'un admin (c'est lui qui apparaît dans « À vérifier »). Les admins, jamais.
    $en_attente = !est_admin($membre) && $taille > fichiers_seuil_mo() * 1024 * 1024 ? 1 : 0;
    base()->prepare(
        'INSERT INTO fichiers (module_id, dossier_id, nom, nom_stockage, type_mime, taille, depose_par, en_attente, a_verifier)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
    )->execute([
        $module['id'] ?? null, $dossier_id, $nom, $nom_stockage, $type, $taille, $membre['id'],
        $en_attente,
        $en_attente,
    ]);
    return true;
}

// ------------------------------------------------------------
// Vérification par les admins (Administration › Fichiers)
// ------------------------------------------------------------

/**
 * Les fichiers déposés qui n'ont pas encore été vérifiés, les plus anciens d'abord,
 * avec l'endroit où ils sont rangés.
 */
function fichiers_a_verifier(): array
{
    return base()->query(
        'SELECT f.*, CONCAT(mb.prenom, " ", mb.nom) AS deposant, m.nom AS module_nom, m.slug AS module_slug, d.nom AS dossier_nom
         FROM fichiers f
         LEFT JOIN membres mb ON mb.id = f.depose_par
         LEFT JOIN modules m ON m.id = f.module_id
         LEFT JOIN fichiers_dossiers d ON d.id = f.dossier_id
         WHERE f.a_verifier = 1
         ORDER BY f.depose_le, f.id'
    )->fetchAll();
}

function fichiers_nombre_a_verifier(): int
{
    return (int) base()->query('SELECT COUNT(*) FROM fichiers WHERE a_verifier = 1')->fetchColumn();
}

/**
 * Un admin approuve un fichier : il est vérifié, et visible par tous s'il était en attente.
 */
function fichiers_approuver(int $fichier_id, int $admin_id): void
{
    base()->prepare('UPDATE fichiers SET a_verifier = 0, en_attente = 0, verifie_par = ?, verifie_le = NOW() WHERE id = ?')
          ->execute([$admin_id, $fichier_id]);
}

// ------------------------------------------------------------
// Actions sur un dossier (communes à « Église de Réveil » et aux modules)
// ------------------------------------------------------------

/**
 * Traite les formulaires d'une page de dossier (créer, renommer, supprimer),
 * puis revient sur la page. Partagé par /fichiers et l'onglet d'un module,
 * pour que les deux suivent exactement les mêmes règles (leçon n°7).
 */
function fichiers_traiter_actions(array $membre, ?array $module, ?int $dossier_id): void
{
    $action = champ('action');
    if ($action === '') {
        return;
    }
    if (!fichiers_peut_gerer($membre, $module)) {
        page_erreur(403);
    }

    $resultat = match ($action) {
        'creer_dossier'     => fichiers_creer_dossier($module, $dossier_id, champ('nom'), (int) $membre['id']),
        'renommer_dossier'  => fichiers_renommer_dossier($module, (int) champ('cible'), champ('nom')),
        'supprimer_dossier' => fichiers_supprimer_dossier($module, (int) champ('cible')),
        'renommer'          => fichiers_renommer($module, (int) champ('cible'), champ('nom')),
        'supprimer'         => fichiers_supprimer($module, (int) champ('cible')),
        'deplacer'          => fichiers_deplacer($module, (int) champ('cible'), (int) champ('dossier_cible')),
        'deplacer_dossier'  => fichiers_deplacer_dossier($module, (int) champ('cible'), (int) champ('dossier_cible')),
        default             => 'Action inconnue.',
    };
    $succes = [
        'creer_dossier' => 'Dossier créé.', 'renommer_dossier' => 'Dossier renommé.',
        'supprimer_dossier' => 'Dossier supprimé, avec tout son contenu.',
        'renommer' => 'Fichier renommé.', 'supprimer' => 'Fichier supprimé.', 'deplacer' => 'Fichier déplacé.', 'deplacer_dossier' => 'Dossier déplacé, avec son contenu.',
    ];
    message_flash($resultat === true ? $succes[$action] : $resultat, $resultat === true ? 'succes' : 'erreur');
    rediriger(fichiers_adresse($module, $dossier_id));
}

/**
 * Le vrai dossier qui accueille les fichiers fabriqués d'une brique (ex. « Appels »).
 * Il est créé en haut du dossier du module la première fois ; ensuite on peut le
 * renommer, le déplacer et y mettre d'autres fichiers : on le retrouve grâce à
 * sa marque (ex. 'enfants:Appels'), pas à son nom. Renvoie son id.
 */
function fichiers_dossier_automatique(array $module, string $marque, string $nom): int
{
    $req = base()->prepare('SELECT id FROM fichiers_dossiers WHERE module_id = ? AND automatique = ?');
    $req->execute([$module['id'], $marque]);
    $id = $req->fetchColumn();
    if ($id !== false) {
        return (int) $id;
    }
    base()->prepare('INSERT INTO fichiers_dossiers (module_id, parent_id, nom, automatique) VALUES (?, NULL, ?, ?)')
          ->execute([$module['id'], mb_substr($nom, 0, FICHIERS_LONGUEUR_DOSSIER), $marque]);
    return (int) base()->lastInsertId();
}

/**
 * Les fichiers fabriqués par les briques du module (prise « fichiers_generes »).
 * Ex : « Appel 2026-2027 » de la brique Enfants. Chacun reçoit son adresse
 * d'ouverture et le dossier où il apparaît ('dossier_id', null = tout en haut).
 */
function fichiers_generes(array $module): array
{
    $fichiers = [];
    foreach (contributions_module('fichiers_generes', $module) as $code => $liste) {
        foreach ($liste as $fichier) {
            $fichier['adresse'] = '/fichiers/genere?' . http_build_query(['module' => $module['id'], 'brique' => $code, 'cle' => $fichier['cle']]);
            $fichier['dossier_id'] = !empty($fichier['dossier'])
                ? fichiers_dossier_automatique($module, $code . ':' . $fichier['dossier'], $fichier['dossier'])
                : null;
            $fichiers[] = $fichier;
        }
    }
    return $fichiers;
}

/**
 * Prépare tout ce qu'affiche une page de dossier (le template commun « dossier »).
 */
function fichiers_vue_dossier(array $membre, ?array $module, ?int $dossier_id): array
{
    $dossier = $dossier_id ? fichiers_dossier($module, $dossier_id) : null;
    if ($dossier_id && $dossier === null) {
        message_flash('Ce dossier n\'existe plus.', 'erreur');
        rediriger(fichiers_adresse($module));
    }
    // Les fichiers fabriqués par les briques, avant le contenu : leur dossier
    // (ex. « Appels ») est créé la première fois et doit apparaître tout de suite
    $generes = $module !== null ? fichiers_generes($module) : [];
    $contenu = fichiers_contenu($membre, $module, $dossier_id);
    $gestion = fichiers_peut_gerer($membre, $module);

    return [
        'lieu'        => $module,
        'dossier'     => $dossier,
        'chemin'      => fichiers_chemin($dossier),
        'dossiers'    => $contenu['dossiers'],
        'fichiers'    => $contenu['fichiers'],
        'gestion'     => $gestion,
        'admin'       => est_admin($membre),
        'seuil_mo'    => fichiers_seuil_mo(),
        'ici'         => fichiers_adresse($module, $dossier_id),
        // Dans « Église de Réveil », les dossiers des modules apparaissent aussi
        'modules'     => $module === null && $dossier_id === null ? fichiers_dossiers_de_modules($membre) : [],
        // Les fichiers fabriqués qui apparaissent dans ce dossier-ci
        'generes'     => array_values(array_filter($generes, fn($g) => $g['dossier_id'] === $dossier_id)),
        // Pour « Déplacer vers… » (ceux qui gèrent seulement)
        'tous_dossiers' => $gestion ? fichiers_tous_dossiers($module) : [],
    ];
}
