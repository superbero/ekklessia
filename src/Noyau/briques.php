<?php
declare(strict_types=1);

// ============================================================
// LES BRIQUES : tout ce que le noyau sait faire avec elles.
//
// Une brique vit entièrement dans son dossier src/Briques/{code}/ :
//   brique.php      sa fiche : nom, pages, niveaux, et facultativement
//                   'reservee', 'reservee_au_module', 'commune', 'toujours',
//                   'pages_communes', 'prises', 'evenements' (obligatoire)
//
// 'reservee' => 'administration' : seulement dans un module de ce type.
// 'reservee_au_module' => 'media' : seulement dans ce module-là (son adresse,
// lue dans config/app.php pour ne pas écrire le nom de l'église dans le code).
//
// Une brique « toujours » ('toujours' => true) est cochée d'office dans
// chaque module (là où elle est permise) et ne peut pas être décochée
// (ex. Fichiers : chaque module a son dossier). C'est la brique Modules
// qui l'applique, à la création d'un module et à chaque enregistrement.
//
// Une brique « lien » ('lien_externe' => 'https://…') : son onglet mène à un
// autre site, ouvert dans un nouvel onglet (ex. Setly Music, en attendant la
// bascule). On n'arrive jamais dessus en entrant dans le module.
//
// Une brique « commune » ('commune' => true) n'est cochée dans aucun
// module : elle sert à tout le monde (ex. le Calendrier). Ses prises sont
// appelées pour chaque membre, avec une liste de modules vide.
//   fonctions.php   sa logique : requêtes, calculs (facultatif)
//   pages/          ses pages (le traitement)
//   templates/      son affichage
//   migrations/     ses changements de base : 001_….sql, 002_….sql
//
// Le noyau ne connaît AUCUNE brique par son nom : il lit leurs fiches.
// C'est ce qui permet d'ajouter une brique sans toucher au noyau.
//
// Règle des noms : chaque fonction d'une brique commence par son code,
// tiret remplacé par « _ ». Ex : brique « planning » → planning_lister_postes(),
// brique « documents-types » → documents_types_generer(). Toutes les
// fonctions PHP partagent le même annuaire : sans ce préfixe, deux
// briques qui auraient chacune une fonction lister() feraient planter
// le site. Le noyau le vérifie au chargement (voir charger_brique).
//
// Règle des données : chaque fonction de brique qui lit ou écrit des
// données reçoit l'id du module en premier paramètre et filtre dessus,
// pour qu'une brique ne montre jamais les données d'un autre module.
// ============================================================

/**
 * Le préfixe obligatoire des fonctions d'une brique.
 * Ex : 'documents-types' → 'documents_types_'
 */
function prefixe_brique(string $code): string
{
    return str_replace('-', '_', $code) . '_';
}

/**
 * La fiche d'une brique (son brique.php), ou null si la brique n'existe
 * pas dans le code. Le code vient de l'URL ou de la base : on le
 * filtre avant de s'en servir pour construire un chemin de fichier.
 */
function fiche_brique(string $code): ?array
{
    static $fiches = [];

    if (!preg_match('/^[a-z0-9-]+$/', $code)) {
        return null;
    }
    if (!array_key_exists($code, $fiches)) {
        $fichier = DOSSIER_BRIQUES . '/' . $code . '/brique.php';
        $fiches[$code] = is_file($fichier) ? require $fichier : null;
    }
    return $fiches[$code];
}

/**
 * Toutes les briques présentes dans le code, quel que soit le module.
 * La liste vient des dossiers, pas d'une table (décision du plan) :
 * coder une brique suffit à la rendre disponible.
 * Renvoie ['planning' => fiche, ...], par ordre alphabétique du code.
 */
function briques_existantes(): array
{
    $briques = [];
    foreach (glob(DOSSIER_BRIQUES . '/*/brique.php') ?: [] as $fichier) {
        $code = basename(dirname($fichier));
        $fiche = fiche_brique($code);
        if ($fiche !== null) {
            $briques[$code] = $fiche;
        }
    }
    ksort($briques);
    return $briques;
}

/**
 * Charge la logique d'une brique (son fonctions.php), une seule fois.
 *
 * Au passage, vérifie la règle des noms : une fonction sans le préfixe
 * de la brique fait échouer le chargement avec un message clair, plutôt
 * qu'un plantage mystérieux le jour où une autre brique utilisera le
 * même nom (leçon n°3 : ne jamais laisser une erreur passer en silence).
 */
function charger_brique(string $code): void
{
    static $chargees = [];

    if (isset($chargees[$code]) || fiche_brique($code) === null) {
        return;
    }
    $chargees[$code] = true;

    $fichier = DOSSIER_BRIQUES . '/' . $code . '/fonctions.php';
    if (!is_file($fichier)) {
        return; // une brique très simple peut ne pas avoir de logique propre
    }

    $avant = get_defined_functions()['user'];
    require_once $fichier;
    $nouvelles = array_diff(get_defined_functions()['user'], $avant);

    // PHP range les noms de fonctions en minuscules : on compare en minuscules
    $prefixe = prefixe_brique($code);
    foreach ($nouvelles as $fonction) {
        if (!str_starts_with($fonction, $prefixe)) {
            throw new LogicException(
                "Brique « $code » : la fonction $fonction() doit commencer par « $prefixe » (règle des noms, voir src/Noyau/briques.php)"
            );
        }
    }
}

/**
 * Les briques cochées d'un module, dans l'ordre choisi par l'admin,
 * en ignorant celles qui n'existent pas (ou plus) dans le code.
 * Renvoie ['planning' => fiche, 'fichiers' => fiche, ...]
 */
function briques_du_module(array $module): array
{
    $req = base()->prepare('SELECT brique FROM module_briques WHERE module_id = ? ORDER BY ordre, brique');
    $req->execute([$module['id']]);

    $briques = [];
    foreach ($req->fetchAll(PDO::FETCH_COLUMN) as $code) {
        $fiche = fiche_brique($code);
        if ($fiche !== null) {
            $briques[$code] = $fiche;
        }
    }
    return $briques;
}

/**
 * Une brique « réservée » (fiche : 'reservee' => 'administration') ne peut
 * être cochée que dans un module de ce type. Ex : la gestion des comptes
 * n'a rien à faire dans le module Média.
 */
function brique_permise_dans(array $fiche, array $module): bool
{
    $reservee = $fiche['reservee'] ?? null;
    if ($reservee !== null && $reservee !== $module['type']) {
        return false;
    }
    // 'reservee_au_module' => adresse d'un module : cette brique n'a de sens que là
    // (ex. Publications, seulement dans Média : le blog de l'église est unique)
    $seul_module = $fiche['reservee_au_module'] ?? null;
    return $seul_module === null || $seul_module === $module['slug'];
}

/**
 * La première brique du module dont le membre peut ouvrir la page principale.
 * Ex : un responsable entre dans Administration → il arrive sur la première
 * brique qui le concerne, pas sur une page réservée aux admins.
 */
function premiere_brique_accessible(array $membre, array $module): ?string
{
    foreach (briques_du_module($module) as $code => $fiche) {
        $principale = $fiche['pages'][''] ?? null;
        // Entrer dans un module ne doit jamais faire quitter Ekklesia
        if (isset($fiche['lien_externe'])) {
            continue;
        }
        if ($principale !== null && brique_permise_dans($fiche, $module)
            && a_le_niveau($membre, $module, $principale['niveau'])) {
            return $code;
        }
    }
    return null;
}

/**
 * Où mène la tuile d'un module sur le tableau de bord ?
 *
 * Si le module contient une brique « lien » ('lien_externe' dans sa fiche),
 * c'est que le service vit sur un autre site pour l'instant (ex. Setly dans
 * Louange). On y va directement, dans un nouvel onglet : le service ne perd
 * pas son utilisateur au moment où il clique.
 *
 * Sinon, on entre dans le module (/m/slug), comme avant. Et le jour où la
 * brique externe est supprimée (ex. bascule de Setly, étape 15), la même
 * tuile pointe automatiquement sur /m/louange, sans modifier cette fonction
 * ni le tableau de bord : la convention « une tuile = un service, sa
 * destination est décidée par ses fiches » reste stable.
 *
 * La tuile principale d'un module suit donc SA première brique externe,
 * pas la dernière : un service garde toujours une porte d'entrée cohérente.
 *
 * Renvoie ['url' => '…', 'externe' => bool].
 */
function destination_module(array $module): array
{
    foreach (briques_du_module($module) as $fiche) {
        $lien = $fiche['lien_externe'] ?? null;
        if (is_string($lien) && trim($lien) !== '' && brique_permise_dans($fiche, $module)) {
            return ['url' => trim($lien), 'externe' => true];
        }
    }
    return ['url' => url_module($module['slug']), 'externe' => false];
}

// ------------------------------------------------------------
// LES PRISES
// Une page commune (Tableau de bord, Calendrier...) doit montrer des
// choses qui viennent des briques : les prochains services viennent du
// Planning, par exemple. Plutôt que d'écrire « Planning » dans le
// Tableau de bord, chaque brique déclare dans sa fiche ce qu'elle
// « branche » sur chaque prise :
//
//   'prises' => ['tableau_de_bord' => 'planning_bloc_tableau_de_bord'],
//
// La page commune demande « qui a quelque chose pour moi ? » et assemble
// les réponses sans connaître les briques. Ajouter une brique ajoute son
// bloc au Tableau de bord, sans modifier le Tableau de bord.
//
// Prises existantes et ce que la fonction branchée doit renvoyer :
//   'tableau_de_bord' : fonction(array $membre, array $modules): ?array
//       $modules = les modules du membre où cette brique est cochée.
//       Renvoie ['titre' => '…', 'contenu' => HTML déjà échappé],
//       ou null s'il n'y a rien à montrer.
//   'calendrier' : fonction(array $membre, string $du, string $au): array   (appelée par contributions_globales)
//       Ce que la brique met dans le Calendrier entre deux dates (AAAA-MM-JJ, inclus).
//       Une liste d'éléments : ['date' => 'AAAA-MM-JJ', 'heure_debut' => ?'HH:MM:SS',
//       'heure_fin' => ?'HH:MM:SS', 'titre' => '…', 'detail' => ?'…' (ex. « tu sers : Média (Photo) »),
//       'lien' => ?'/m/…', 'pour_moi' => bool (la personne y a un rôle : sert dans son agenda),
//       'habituel' => bool (ce qui revient chaque semaine, masquable dans la Liste)].
//       Ex : le Planning y met les cultes.
//   'etiquettes_membres' : fonction(int $module_id): array      (appelée par contributions_module)
//       Des petites étiquettes à afficher à côté du nom des membres
//       du module : [membre_id => ['Piano', 'Chant'], ...].
//       Ex : le Planning y met les postes que chacun sait tenir.
//   'postes_du_module' : fonction(int $module_id): array      (appelée par contributions_module)
//       Les postes du module, dans l'ordre : [poste_id => 'Moniteur groupe 1', ...].
//       Ex : la brique Enfants relie chaque groupe d'enfants à un poste du Planning.
//   'postes_tenus' : fonction(int $module_id, int $membre_id, string $date): array   (contributions_module)
//       Les ids des postes que la personne tient dans ce module ce jour-là (AAAA-MM-JJ).
//       Ex : un moniteur ne fait l'appel que du groupe dont il tient le poste ce dimanche.
//   'fichiers_generes' : fonction(int $module_id): array      (appelée par contributions_module)
//       Des fichiers fabriqués à la demande, montrés dans le dossier du module :
//       liste de ['cle' => 'appel-2026-2027' (a-z, 0-9, tirets), 'nom' => 'Appel 2026-2027.csv',
//       'modifie_le' => ?'AAAA-MM-JJ HH:MM:SS', 'dossier' => ?'Appels' (rangés dans un vrai dossier,
//       créé la première fois en haut du dossier du module : on peut le renommer, le déplacer
//       et y mettre d'autres fichiers, mais pas le supprimer ; sans 'dossier', tout en haut)].
//       Les fichiers eux-mêmes : ni supprimables, ni renommables, ni déplaçables.
//   'fichier_genere' : fonction(int $module_id, string $cle): ?array   (appelée par contributions_module)
//       Le contenu d'un de ces fichiers : ['nom' => …, 'type' => 'text/csv', 'contenu' => texte],
//       ou null s'il n'existe pas. Les droits (membre du module) sont vérifiés par Fichiers.
//   'personnes_documents' : fonction(int $module_id): array   (appelée par contributions_module)
//       Des personnes pour qui remplir un document (ex. les enfants), et ce qu'on sait d'elles :
//       ['titre' => 'Enfants', 'champs' => ['enfant' => 'Prénom et nom de l\'enfant', …],
//        'groupes' => ['Groupe 1' => [id => ['nom' => 'Léo Martin', 'valeurs' => ['enfant' => 'Léo Martin', …]]]]].
//       Ex : la brique Enfants, pour que Documents types remplisse {enfant}, {parent}… tout seul.
//   'evenements_publics' : fonction(int $limite): array      (appelée par contributions_globales)
//       Les prochains événements à montrer sur le site public (cochés « Afficher sur le site ») :
//       liste de ['date_debut', 'date_fin' (?), 'heure_debut' (?), 'heure_fin' (?), 'titre',
//       'lieu' (?), 'description' (?)], du plus proche au plus lointain. Ex : le Calendrier.
//   'dernier_article' : fonction(): ?array                   (appelée par contributions_globales)
//       Le dernier article publié, pour l'accueil du site public : ['titre', 'adresse' (/blog/…),
//       'date' (AAAA-MM-JJ…), 'extrait', 'auteur' (?)], ou null. Ex : Publications.
//   'formulaire_newsletter' : fonction(string $retour): ?string   (appelée par contributions_globales)
//       Le formulaire « Recevoir les nouveaux articles », en HTML déjà échappé, pour l'accueil
//       du site public ; $retour = l'adresse où revenir après l'inscription. Ex : Publications.
//   'robot' : fonction(): ?string                          (appelée par lancer_robot())
//       Le travail à faire en arrière-plan, toutes les 10 minutes (tâche planifiée
//       d'Infomaniak, ou bouton /robot des admins). Renvoie un court compte rendu
//       (« 12 emails envoyés »), ou null s'il n'y avait rien à faire. Ex : la newsletter.
// (Les prochaines seront ajoutées ici avec leur contrat.)
// ------------------------------------------------------------

/**
 * Appelle TOUTES les briques qui se branchent sur la prise, cochées ou non,
 * avec les arguments donnés. Pour ce qui concerne toute l'église, quel que
 * soit le module : ex. les cultes du Planning dans le Calendrier.
 * Renvoie [code de la brique => ce que la fonction a renvoyé].
 */
function contributions_globales(string $prise, mixed ...$arguments): array
{
    $resultats = [];
    foreach (briques_existantes() as $code => $fiche) {
        $fonction = $fiche['prises'][$prise] ?? null;
        if ($fonction === null) {
            continue;
        }
        charger_brique($code);
        if (!function_exists($fonction)) {
            throw new LogicException("Brique « $code » : la prise « $prise » appelle $fonction(), qui n'existe pas dans fonctions.php");
        }
        $resultats[$code] = $fonction(...$arguments);
    }
    return $resultats;
}

/**
 * Comme contributions(), mais pour UN module : appelle les briques cochées
 * dans ce module qui se branchent sur la prise, avec l'id du module puis
 * les arguments donnés (ex. une personne et une date pour 'postes_tenus').
 * Renvoie [code de la brique => ce que la fonction a renvoyé].
 */
function contributions_module(string $prise, array $module, mixed ...$arguments): array
{
    $resultats = [];
    foreach (briques_du_module($module) as $code => $fiche) {
        $fonction = $fiche['prises'][$prise] ?? null;
        if ($fonction === null) {
            continue;
        }
        charger_brique($code);
        if (!function_exists($fonction)) {
            throw new LogicException("Brique « $code » : la prise « $prise » appelle $fonction(), qui n'existe pas dans fonctions.php");
        }
        $resultats[$code] = $fonction((int) $module['id'], ...$arguments);
    }
    return $resultats;
}

/**
 * Appelle toutes les fonctions branchées sur une prise, pour ce membre.
 * Renvoie [code de la brique => ce que la fonction a renvoyé], sans les null.
 */
function contributions(string $prise, array $membre): array
{
    // Une brique n'est interrogée que si elle est cochée dans au moins un
    // module du membre : elle ne reçoit que ces modules-là
    $modules_par_brique = [];
    foreach (mes_modules($membre) as $module) {
        foreach (briques_du_module($module) as $code => $fiche) {
            $modules_par_brique[$code][] = $module;
        }
    }

    // Les briques communes concernent tout le monde, sans module
    foreach (briques_existantes() as $code => $fiche) {
        if (!empty($fiche['commune'])) {
            $modules_par_brique[$code] ??= [];
        }
    }

    $resultats = [];
    foreach ($modules_par_brique as $code => $modules) {
        $fonction = fiche_brique($code)['prises'][$prise] ?? null;
        if ($fonction === null) {
            continue;
        }

        charger_brique($code);
        if (!function_exists($fonction)) {
            // Fiche et code ne correspondent pas : un bug à voir tout de suite (leçon n°3)
            throw new LogicException("Brique « $code » : la prise « $prise » appelle $fonction(), qui n'existe pas dans fonctions.php");
        }

        $resultat = $fonction($membre, $modules);
        if ($resultat !== null) {
            $resultats[$code] = $resultat;
        }
    }
    return $resultats;
}

// ------------------------------------------------------------
// LES ÉVÉNEMENTS
// Le sens inverse des prises : le noyau annonce qu'il s'est passé
// quelque chose, et chaque brique concernée réagit sur SES données.
// Ex : quand quelqu'un quitte la Louange, la brique Membres efface ses
// rôles dans la Louange, et plus tard le Planning effacera ses services
// à venir. Le noyau n'a pas à connaître les tables des briques.
//
// Une brique s'abonne dans sa fiche :
//   'evenements' => ['membre_quitte_module' => 'membres_quand_quitte_module'],
//
// Événements existants et ce que la fonction reçoit :
//   'membre_quitte_module' : fonction(int $module_id, int $membre_id): void
//       La personne ne fait plus partie du module (retirée par un
//       responsable ou un admin, ou partie d'elle-même).
// ------------------------------------------------------------

/**
 * Prévient toutes les briques abonnées à cet événement, qu'elles soient
 * cochées ou non dans un module (une brique décochée garde ses données).
 */
function annoncer(string $evenement, mixed ...$arguments): void
{
    foreach (briques_existantes() as $code => $fiche) {
        $fonction = $fiche['evenements'][$evenement] ?? null;
        if ($fonction === null) {
            continue;
        }

        charger_brique($code);
        if (!function_exists($fonction)) {
            throw new LogicException("Brique « $code » : l'événement « $evenement » appelle $fonction(), qui n'existe pas dans fonctions.php");
        }
        $fonction(...$arguments);
    }
}

// ------------------------------------------------------------
// Les templates d'une brique
// ------------------------------------------------------------

/**
 * Calcule le HTML d'un template d'une brique précise et le renvoie.
 * Sert aux prises : le Tableau de bord n'est « dans » aucune brique,
 * il faut donc dire de quelle brique vient le template.
 * Ex : rendre_template_brique('planning', 'tableau-de-bord', ['services' => $s])
 */
function rendre_template_brique(string $code, string $template, array $variables = []): string
{
    return rendre_template(DOSSIER_BRIQUES . '/' . $code . '/templates/' . $template . '.php', $variables);
}

/**
 * Affiche un template de la brique en cours, seul (sans le layout).
 * Ex : dans la brique planning, afficher_brique('ligne', [...])
 *   → src/Briques/planning/templates/ligne.php
 */
function afficher_brique(string $template, array $variables = []): void
{
    inclure_template(chemin_template_brique($template), $variables);
}

/**
 * Affiche une page complète de la brique en cours : son template dans le layout.
 * Ex : afficher_page_brique('Planning', 'liste', ['cultes' => $cultes]);
 */
function afficher_page_brique(string $titre, string $template, array $variables = []): void
{
    $variables['module'] ??= contexte('module');
    afficher_dans_layout($titre, chemin_template_brique($template), $variables);
}

function chemin_template_brique(string $template): string
{
    $code = contexte('brique');
    if ($code === null) {
        throw new LogicException('Template de brique demandé en dehors d\'une brique');
    }
    return DOSSIER_BRIQUES . '/' . $code . '/templates/' . $template . '.php';
}

// ------------------------------------------------------------
// LE ROBOT : le travail fait en arrière-plan, sans que personne ne clique
// (ex. envoyer la newsletter d'un article programmé). Chez Infomaniak, une
// tâche planifiée lance taches/robot.php toutes les 10 minutes ; sur le Mac,
// le bouton de la page /robot (admins) fait la même chose.
// ------------------------------------------------------------

/**
 * Lance le travail de toutes les briques branchées sur la prise « robot ».
 * Un seul robot à la fois : si le précédent tourne encore (beaucoup d'emails),
 * celui-ci s'arrête tout de suite au lieu d'envoyer les mêmes emails en double.
 * Renvoie [code de la brique => compte rendu].
 */
function lancer_robot(): array
{
    $verrou = fopen(DOSSIER_STOCKAGE . '/robot.verrou', 'c');
    if ($verrou === false) {
        throw new RuntimeException('Impossible de créer stockage/robot.verrou');
    }
    if (!flock($verrou, LOCK_EX | LOCK_NB)) {
        fclose($verrou);
        return ['robot' => 'Un robot tourne déjà : rien fait cette fois.'];
    }
    try {
        $comptes_rendus = ['noyau' => robot_noyau()] + contributions_globales('robot');
        return array_filter($comptes_rendus, fn($compte_rendu) => $compte_rendu !== null);
    } finally {
        flock($verrou, LOCK_UN);
        fclose($verrou);
    }
}

/**
 * Le ménage du noyau, à chaque passage du robot (promis dans la page
 * confidentialité, RGPD) : on ne garde pas plus longtemps que nécessaire
 *   - les tentatives de connexion ratées (email et adresse IP) : 1 jour ;
 *   - les liens « mot de passe oublié » expirés ou utilisés : 1 jour ;
 *   - les « rester connecté » arrivés à leur fin.
 */
function robot_noyau(): ?string
{
    $base = base();
    $effaces = $base->exec('DELETE FROM tentatives_connexion WHERE tentee_le < NOW() - INTERVAL 1 DAY')
             + $base->exec('DELETE FROM jetons_mot_de_passe WHERE expire_le < NOW() - INTERVAL 1 DAY')
             + $base->exec('DELETE FROM sessions_persistantes WHERE expire_le < NOW()');
    return $effaces > 0 ? "Ménage : $effaces trace(s) de connexion effacée(s)." : null;
}
