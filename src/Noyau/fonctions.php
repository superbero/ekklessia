<?php
declare(strict_types=1);

// Petits outils partagés par toutes les pages et toutes les briques.

/**
 * Échappe un texte avant de l'afficher dans du HTML.
 *
 * Sans ça, si quelqu'un s'appelle « <script>... », son nom serait
 * exécuté comme du code dans la page des autres (faille XSS).
 * Règle : TOUT ce qui vient de la base ou d'un formulaire passe par e().
 */
function e(?string $texte): string
{
    return htmlspecialchars($texte ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Envoie le visiteur vers une autre page et arrête le script.
 * Le exit est important : sans lui, le reste de la page continuerait
 * de s'exécuter en arrière-plan.
 */
function rediriger(string $adresse): never
{
    header('Location: ' . $adresse);
    exit;
}

/**
 * Lien vers un fichier de public/assets avec sa date de modification.
 * Ex : asset('css/style.css') → /assets/css/style.css?v=1730551200
 *
 * Quand le fichier change, l'adresse change, donc le navigateur
 * recharge la nouvelle version au lieu de garder l'ancienne (leçon n°5).
 */
function asset(string $chemin): string
{
    $fichier = RACINE . '/public/assets/' . $chemin;
    $version = is_file($fichier) ? filemtime($fichier) : 0;
    return '/assets/' . $chemin . '?v=' . $version;
}

/**
 * Transforme un texte en morceau d'adresse : minuscules, sans accents,
 * mots séparés par des tirets. Ex : « Éducation chrétienne » → « education-chretienne ».
 * Ne vérifie pas si l'adresse est déjà prise : c'est à l'appelant de le faire.
 */
function fabriquer_slug(string $texte, int $longueur, string $par_defaut): string
{
    // « œ » et « æ » ne sont pas des lettres accentuées : on les écrit en deux lettres
    $texte = strtr(mb_strtolower(trim($texte)), ['œ' => 'oe', 'æ' => 'ae']);
    // On retire les accents : « é » devient « e » + accent, puis on jette l'accent.
    // Normalizer vient de l'extension intl ; sans elle, iconv fait l'équivalent.
    if (class_exists('Normalizer')) {
        $texte = Normalizer::normalize($texte, Normalizer::FORM_D) ?: $texte;
        $texte = preg_replace('/\p{Mn}/u', '', $texte);
    } else {
        $texte = iconv('UTF-8', 'ASCII//TRANSLIT', $texte) ?: $texte;
    }
    $texte = preg_replace('/[^a-z0-9]+/', '-', $texte);
    $slug = trim(mb_substr(trim($texte, '-'), 0, $longueur), '-');
    return $slug === '' ? $par_defaut : $slug;
}

/**
 * Construit l'URL d'une page de module.
 * Ex : url_module('media', 'publications', 'nouveau') → /m/media/publications/nouveau
 *
 * Toujours passer par ici plutôt qu'écrire l'URL à la main :
 * si le format des URL change un jour, on ne corrige qu'ici.
 */
function url_module(string $slug, string $brique = '', string $page = ''): string
{
    $morceaux = array_filter(['m', $slug, $brique, $page], fn($m) => $m !== '');
    return '/' . implode('/', array_map('rawurlencode', $morceaux));
}

/**
 * Affiche un template du dossier templates/ en lui passant des variables.
 * Ex : afficher('public/accueil', ['titre' => 'Bienvenue']);
 *   → dans le template, $titre vaut 'Bienvenue'.
 *
 * Le traitement reste dans la page, l'affichage dans le template :
 * on pourra refaire le design sans toucher à la logique.
 */
function afficher(string $template, array $variables = []): void
{
    inclure_template(DOSSIER_TEMPLATES . '/' . $template . '.php', $variables);
}

/**
 * Affiche une page d'Ekklesia complète : le template donné, placé
 * dans le layout (en-tête, menu, pied de page).
 * Ex : afficher_page('Tableau de bord', 'membres/tableau-de-bord', ['membre' => $membre]);
 */
function afficher_page(string $titre, string $template, array $variables = []): void
{
    afficher_dans_layout($titre, DOSSIER_TEMPLATES . '/' . $template . '.php', $variables);
}

/**
 * Affiche une page seule, sans menu : connexion, inscription, erreurs,
 * compte en attente... (cadre centré avec la flamme et « Ekklesia »).
 * Ex : afficher_page_seule('Connexion', 'public/connexion', ['erreur' => $erreur]);
 */
function afficher_page_seule(string $titre, string $template, array $variables = []): void
{
    $contenu = rendre_template(DOSSIER_TEMPLATES . '/' . $template . '.php', $variables);
    inclure_template(DOSSIER_TEMPLATES . '/page-seule.php', [
        'titre'    => $titre,
        'contenu'  => $contenu,
        'messages' => lire_messages_flash(),
    ]);
}

/**
 * Une page du site public (accueil, blog…) : son contenu dans l'habillage
 * du site de l'église (templates/page-publique.php : en-tête, menu, pied de page).
 * $pleine_largeur : le contenu gère lui-même ses bandes pleine largeur (l'accueil) ;
 * sinon il est posé dans une colonne centrée (le blog).
 */
function afficher_page_publique(string $titre, string $fichier_template, array $variables = [], bool $pleine_largeur = false): void
{
    inclure_template(DOSSIER_TEMPLATES . '/page-publique.php', [
        'titre'          => $titre,
        'contenu'        => rendre_template($fichier_template, $variables),
        'membre'         => membre_connecte(),
        'messages'       => lire_messages_flash(),
        'pleine_largeur' => $pleine_largeur,
        'accueil'        => contexte('chemin') === '/',
        // « Blog » n'apparaît dans le menu qu'une fois un article publié (décision
        // de Shirel). Le noyau ne connaît pas Publications : il demande par la prise.
        'blog_actif'     => array_filter(contributions_globales('dernier_article')) !== [],
    ]);
}

/**
 * Place un template dans le layout d'Ekklesia (en-tête, menu, pied de page).
 * Utilisé par afficher_page() et afficher_page_brique().
 */
function afficher_dans_layout(string $titre, string $fichier_template, array $variables): void
{
    $contenu = rendre_template($fichier_template, $variables);

    $membre = membre_connecte();
    if ($membre === null) {
        // Le layout d'Ekklesia est réservé aux membres connectés :
        // une page publique qui l'appellerait est un bug (leçon n°3)
        throw new LogicException('afficher_page() appelé sans membre connecté');
    }

    inclure_template(DOSSIER_TEMPLATES . '/layout.php', [
        'titre'    => $titre,
        'contenu'  => $contenu,
        'membre'   => $membre,
        'module'   => contexte('module'),
        'menu'     => menu_membre($membre),
        'messages' => lire_messages_flash(),
    ]);
}

/**
 * Calcule le HTML d'un template et le renvoie dans une variable
 * au lieu de l'afficher. Le contenu est préparé AVANT l'habillage :
 * une erreur dans la page n'affiche donc pas un demi-layout.
 */
function rendre_template(string $fichier, array $variables): string
{
    ob_start(); // « retiens ce qui va être affiché au lieu de l'envoyer »
    try {
        inclure_template($fichier, $variables);
        return ob_get_clean();
    } catch (Throwable $erreur) {
        ob_end_clean();
        throw $erreur;
    }
}

/**
 * Inclut un fichier de template précis. Utilisé par afficher(),
 * afficher_page() et les fonctions des briques, pour ne pas écrire
 * deux fois la même chose (leçon n°7).
 */
function inclure_template(string $fichier, array $variables): void
{
    if (!is_file($fichier)) {
        // On refuse d'échouer en silence (leçon n°3)
        throw new RuntimeException('Template introuvable : ' . $fichier);
    }

    extract($variables, EXTR_SKIP);
    require $fichier;
}

/**
 * Affiche une page d'erreur (404, 403) avec le bon code HTTP et arrête tout.
 * Le code HTTP compte : il dit au navigateur et aux moteurs de recherche
 * que la page n'existe pas, au lieu de faire croire qu'elle est normale.
 */
function page_erreur(int $code): never
{
    $titres = [403 => 'Accès refusé', 404 => 'Page introuvable'];
    http_response_code($code);
    afficher_page_seule($titres[$code] ?? 'Erreur', 'erreurs/' . $code);
    exit;
}

/**
 * Lit un réglage de config/app.php (lu une seule fois par visite).
 * Ex : reglage('culte_dimanche')['fin'] → '20:00'
 * Les données propres à l'église vivent là, pas dans le code.
 */
function reglage(string $cle, mixed $par_defaut = null): mixed
{
    static $config = null;
    $config ??= require RACINE . '/config/app.php';
    return $config[$cle] ?? $par_defaut;
}

/**
 * Une date en toutes lettres, en français : « dimanche 15 novembre ».
 * Avec $annee : « dimanche 15 novembre 2026 ».
 * Écrite à la main plutôt qu'avec l'extension intl, pas toujours installée.
 */
function date_longue(string $date, bool $annee = false): string
{
    static $jours = ['dimanche', 'lundi', 'mardi', 'mercredi', 'jeudi', 'vendredi', 'samedi'];
    static $mois = [1 => 'janvier', 'février', 'mars', 'avril', 'mai', 'juin',
                    'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'];

    $moment = new DateTimeImmutable($date);
    $texte = $jours[(int) $moment->format('w')] . ' ' . (int) $moment->format('j') . ' ' . $mois[(int) $moment->format('n')];
    return $annee ? $texte . ' ' . $moment->format('Y') : $texte;
}

/**
 * Une heure lisible : '08:00:00' → « 8 h », '19:30:00' → « 19 h 30 ».
 */
function heure_courte(string $heure): string
{
    [$h, $m] = array_map('intval', explode(':', $heure));
    return $h . ' h' . ($m > 0 ? ' ' . str_pad((string) $m, 2, '0', STR_PAD_LEFT) : '');
}

/**
 * Déplace un élément d'un cran dans une liste ordonnée d'ids, et renvoie
 * la nouvelle liste. Sert aux flèches ▲▼ (modules dans le menu, postes…) :
 * chaque brique enregistre ensuite les positions 1, 2, 3… dans sa table.
 * Ex : nouvel_ordre([4, 7, 9], 9, 'monter') → [4, 9, 7]
 */
function nouvel_ordre(array $ids, int $id, string $sens): array
{
    $ids = array_values(array_map('intval', $ids));
    $position = array_search($id, $ids, true);
    $voisin = $position === false ? false : ($sens === 'monter' ? $position - 1 : $position + 1);

    if ($voisin === false || $voisin < 0 || $voisin >= count($ids)) {
        return $ids; // déjà en haut ou en bas : rien à faire
    }
    [$ids[$position], $ids[$voisin]] = [$ids[$voisin], $ids[$position]];
    return $ids;
}

/**
 * Un lien qui ouvre WhatsApp sur le numéro d'une personne, avec un message
 * déjà écrit (gratuit : c'est la personne qui envoie, depuis son téléphone).
 * Le numéro est enregistré au format international (+33612345678) :
 * WhatsApp le veut sans le « + ». Renvoie null si le numéro est inutilisable.
 */
function lien_whatsapp(string $telephone, string $message): ?string
{
    $chiffres = preg_replace('/\D/', '', $telephone);
    if (strlen($chiffres) < 8) {
        return null;
    }
    return 'https://wa.me/' . $chiffres . '?text=' . rawurlencode($message);
}

/**
 * Lit un paramètre modifiable depuis le site (table `parametres`), ou la
 * valeur par défaut s'il n'a jamais été changé.
 * Ex : parametre('fichiers_seuil_mo', '20')
 */
function parametre(string $cle, string $par_defaut): string
{
    $req = base()->prepare('SELECT valeur FROM parametres WHERE cle = ?');
    $req->execute([$cle]);
    $valeur = $req->fetchColumn();
    return $valeur === false ? $par_defaut : $valeur;
}

function enregistrer_parametre(string $cle, string $valeur): void
{
    base()->prepare('INSERT INTO parametres (cle, valeur) VALUES (?, ?) ON DUPLICATE KEY UPDATE valeur = VALUES(valeur)')
          ->execute([$cle, $valeur]);
}

/**
 * Le verset du jour du site public, tiré de config/versets.txt
 * (une ligne « Référence | texte » par verset). Le même toute la journée,
 * un autre le lendemain. Renvoie ['reference' => …, 'texte' => …].
 */
function verset_du_jour(): array
{
    // Si le fichier manque ou est vide, le verset de l'ancien site
    $par_defaut = ['reference' => 'Habacuc 3:2', 'texte' => 'Ô Éternel, accomplis ton œuvre dans le cours des années !'];

    $fichier = RACINE . '/config/versets.txt';
    $lignes = is_file($fichier) ? file($fichier, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) : false;
    if ($lignes === false) {
        return $par_defaut;
    }
    $versets = [];
    foreach ($lignes as $ligne) {
        if (str_starts_with(ltrim($ligne), '#') || !str_contains($ligne, '|')) {
            continue;
        }
        [$reference, $texte] = array_map('trim', explode('|', $ligne, 2));
        if ($reference !== '' && $texte !== '') {
            $versets[] = ['reference' => $reference, 'texte' => $texte];
        }
    }
    if ($versets === []) {
        return $par_defaut;
    }

    // Le numéro du jour, mélangé : le fichier est rangé par livre de la Bible,
    // on ne veut pas tout Ésaïe à la suite. Multiplier par un nombre premier
    // avec le nombre de versets parcourt chacun une fois avant de recommencer.
    $nombre = count($versets);
    $jour = intdiv((new DateTimeImmutable('today'))->getTimestamp() + (int) date('Z'), 86400);
    $pas = 7919;   // nombre premier
    while ($nombre % $pas === 0) {
        $pas += 2;
    }
    return $versets[($jour * $pas) % $nombre];
}

/**
 * Pour les pages du site public : une section sur deux a un fond gris chaud.
 * Renvoie une fonction qui donne, à chaque appel, la classe de la section suivante.
 * Ex : $fond = alternance_fonds(); $fond() → 'sec alt', $fond() → 'sec'…
 */
function alternance_fonds(): Closure
{
    $alterne = false;
    return function () use (&$alterne): string {
        $alterne = !$alterne;
        return $alterne ? 'sec alt' : 'sec';
    };
}
