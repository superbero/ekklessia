<?php
declare(strict_types=1);

// ============================================================
// LE GARDIEN
// Toutes les URL arrivent ici (via public/index.php). Pour chacune :
//   1. on vérifie que l'URL est propre (pas de « ../ » ni de caractères bizarres) ;
//   2. on vérifie le jeton CSRF si un formulaire est envoyé ;
//   3. on trouve la page demandée ;
//   4. on vérifie les droits ;
//   5. seulement alors, on ouvre la page.
// Une page qui n'est déclarée nulle part ne peut pas être ouverte.
//
// Deux sortes d'URL :
//   /connexion, /tableau-de-bord...   → pages communes (src/Pages/routes.php)
//   /m/{module}/{brique}/{page}       → pages d'une brique, dans un module
// ============================================================

function demarrer_gardien(): void
{
    $morceaux = morceaux_url();
    contexte('chemin', '/' . implode('/', $morceaux));

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        // Les routes déclarées avec 'csrf' => false sont des appels
        // serveur-à-serveur (webhooks, APIs) : elles ne viennent pas
        // d'un formulaire navigateur, donc pas de jeton CSRF.
        // Leur authentification repose sur un en-tête secret (X-Sync-Token).
        $uri = ltrim($_SERVER['REQUEST_URI'] ?? '/', '/');
        $route_courante = routes_communes()[$uri] ?? null;
        $csrf_requis = $route_courante === null || ($route_courante['csrf'] ?? true) !== false;
        if ($csrf_requis) {
            verifier_csrf();
        }
    }

    if (($morceaux[0] ?? '') === 'm') {
        ouvrir_page_module(array_slice($morceaux, 1));
    } else {
        ouvrir_page_commune(implode('/', $morceaux));
    }
}

/**
 * Découpe l'URL demandée en morceaux.
 * Ex : /m/media/planning?semaine=2 → ['m', 'media', 'planning']
 */
function morceaux_url(): array
{
    $chemin = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
    $chemin = trim(rawurldecode($chemin), '/');

    if ($chemin === '') {
        return [];
    }

    $morceaux = explode('/', $chemin);

    foreach ($morceaux as $morceau) {
        // Seulement minuscules, chiffres et tirets. Ces morceaux servent
        // à trouver des fichiers : sans ce filtre, une URL contenant
        // « .. » pourrait aller lire config/db.php.
        if (!preg_match('/^[a-z0-9-]+$/', $morceau)) {
            page_erreur(404);
        }
    }

    return $morceaux;
}

// ------------------------------------------------------------
// Pages communes
// ------------------------------------------------------------

/**
 * La liste des pages communes : celles du noyau (src/Pages/routes.php)
 * et celles que les briques déclarent dans leur fiche ('pages_communes'),
 * comme « Mes indisponibilités » du Planning dans Mon compte.
 * Lue une seule fois par visite : le menu s'en sert aussi.
 */
function routes_communes(): array
{
    static $routes = null;
    if ($routes !== null) {
        return $routes;
    }

    $routes = require DOSSIER_PAGES . '/routes.php';
    foreach (briques_existantes() as $code => $fiche) {
        foreach ($fiche['pages_communes'] ?? [] as $url => $route) {
            if (isset($routes[$url])) {
                // Deux pages à la même adresse : on le signale au lieu d'en cacher une (leçon n°3)
                throw new LogicException("Brique « $code » : l'adresse /$url est déjà utilisée");
            }
            $routes[$url] = $route + ['brique' => $code];
        }
    }
    return $routes;
}

/**
 * Une page commune venant d'une brique peut n'avoir de sens que pour
 * certains membres ('visible' => fonction de la brique qui répond oui ou non).
 * Ex : Mes indisponibilités, seulement pour qui fait partie d'un service.
 */
function route_visible(array $route, array $membre): bool
{
    if (!isset($route['visible'])) {
        return true;
    }
    charger_brique($route['brique']);
    if (!function_exists($route['visible'])) {
        throw new LogicException("Brique « {$route['brique']} » : la condition {$route['visible']}() n'existe pas dans fonctions.php");
    }
    return (bool) $route['visible']($membre);
}

function ouvrir_page_commune(string $chemin): void
{
    $route = routes_communes()[$chemin] ?? null;

    // Une adresse déclarée avec « /* » accepte un dernier morceau libre,
    // donné à la page dans $parametre. Ex : 'blog/*' → /blog/mon-article.
    // Le morceau a déjà passé le filtre de morceaux_url() (a-z, 0-9, tirets).
    $parametre = null;
    if ($route === null && str_contains($chemin, '/')) {
        $parent = substr($chemin, 0, strrpos($chemin, '/'));
        $route = routes_communes()[$parent . '/*'] ?? null;
        $parametre = $route !== null ? substr($chemin, strrpos($chemin, '/') + 1) : null;
    }

    if ($route === null || !route_disponible($route)) {
        page_erreur(404);
    }

    $membre = null;

    if ($route['acces'] === 'connecte') {
        // Connecté, même en attente de validation (ex. pouvoir se déconnecter)
        $membre = membre_connecte() ?? rediriger('/connexion');
    }

    if (in_array($route['acces'], ['membre', 'admin'], true)) {
        $membre = exiger_membre_actif();

        if ($route['acces'] === 'admin' && !est_admin($membre)) {
            page_erreur(403);
        }
    }

    // Page apportée par une brique : sa logique est chargée, et ses templates sont trouvés.
    // Une page publique (ex. le lien d'agenda, lu par un téléphone sans connexion)
    // n'a pas de membre ; une condition 'visible' suppose, elle, quelqu'un de connecté.
    if (isset($route['brique'])) {
        if (isset($route['visible']) && ($membre === null || !route_visible($route, $membre))) {
            page_erreur(404);
        }
        contexte('brique', $route['brique']);
        charger_brique($route['brique']);
        executer_page(DOSSIER_BRIQUES . '/' . $route['brique'] . '/pages/' . $route['fichier'] . '.php', ['membre' => $membre, 'parametre' => $parametre]);
        return;
    }

    executer_page(DOSSIER_PAGES . '/' . $route['fichier'] . '.php', ['membre' => $membre, 'parametre' => $parametre]);
}

/**
 * Une route 'test_local' n'existe que sur le Mac de développement
 * (mode debug + visite depuis l'ordinateur lui-même). Partout ailleurs,
 * elle répond « page introuvable » comme si elle n'existait pas.
 */
function route_disponible(array $route): bool
{
    if ($route['acces'] === 'test_local') {
        return APP_DEBUG && in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true);
    }
    return true;
}

// ------------------------------------------------------------
// Pages des modules : /m/{module}/{brique}/{page}
// ------------------------------------------------------------

function ouvrir_page_module(array $morceaux): void
{
    $slug       = $morceaux[0] ?? '';
    $code       = $morceaux[1] ?? '';
    $cle_page   = $morceaux[2] ?? '';

    if ($slug === '' || count($morceaux) > 3) {
        page_erreur(404);
    }

    // La connexion passe AVANT tout le reste : un visiteur ne doit même
    // pas pouvoir savoir quels modules existent en essayant des URL.
    $membre = exiger_membre_actif();

    $module = module_par_slug($slug);
    if ($module === null) {
        page_erreur(404);
    }

    if (!a_le_niveau($membre, $module, 'membre')) {
        page_erreur(403);
    }

    contexte('module', $module);

    // /m/media tout court → on va sur la première brique que la personne peut ouvrir
    if ($code === '') {
        $premiere = premiere_brique_accessible($membre, $module);
        if ($premiere === null) {
            afficher_page($module['nom'], 'membres/module-vide', ['module' => $module]);
            return;
        }
        rediriger(url_module($slug, $premiere));
    }

    // La brique doit être cochée pour ce module ET exister dans le code
    $brique = fiche_brique($code);
    if ($brique === null || !brique_active($module, $code) || !brique_permise_dans($brique, $module)) {
        page_erreur(404);
    }

    $page = $brique['pages'][$cle_page] ?? null;
    if ($page === null) {
        page_erreur(404);
    }

    if (!a_le_niveau($membre, $module, $page['niveau'])) {
        page_erreur(403);
    }

    contexte('brique', $code);
    // La logique de la brique (fonctions.php) est chargée avant sa page
    charger_brique($code);

    executer_page(DOSSIER_BRIQUES . '/' . $code . '/pages/' . $page['fichier'] . '.php', [
        'membre' => $membre,
        'module' => $module,
    ]);
}

// ------------------------------------------------------------
// Outils du gardien
// ------------------------------------------------------------

/**
 * Exige un membre connecté ET validé par un admin, sinon l'arrête :
 * pas connecté → page de connexion ; en attente → message d'attente.
 */
function exiger_membre_actif(): array
{
    $membre = membre_connecte();

    if ($membre === null) {
        // On retient la page voulue pour y revenir après la connexion
        if ($_SERVER['REQUEST_METHOD'] === 'GET') {
            $_SESSION['apres_connexion'] = contexte('chemin');
        }
        rediriger('/connexion');
    }

    if ($membre['statut'] !== 'actif') {
        afficher_page_seule('Compte en attente', 'membres/en-attente', ['membre' => $membre]);
        exit;
    }

    return $membre;
}

/**
 * Ouvre le fichier d'une page en lui donnant ses variables
 * ($membre, et $module pour une brique).
 * Dans une fonction, la page ne voit que ces variables-là,
 * pas celles du gardien : elle ne peut rien modifier par accident.
 */
function executer_page(string $fichier, array $variables): void
{
    if (!is_file($fichier)) {
        // Déclarée mais absente : c'est un bug, pas une page inexistante (leçon n°3)
        throw new RuntimeException('Page déclarée mais fichier introuvable : ' . $fichier);
    }

    extract($variables, EXTR_SKIP);
    require $fichier;
}

/**
 * Mémoire de la visite en cours : URL demandée ('chemin'), module ('module')
 * et brique ('brique'). Le gardien la remplit, le layout et le menu la lisent
 * pour savoir quoi afficher et quel lien mettre en surbrillance.
 *   contexte('module', $module)  → enregistre
 *   contexte('module')           → relit (null si rien)
 */
function contexte(string $cle, mixed $valeur = null): mixed
{
    static $memoire = [];
    if (func_num_args() === 2) {
        $memoire[$cle] = $valeur;
    }
    return $memoire[$cle] ?? null;
}
