<?php
declare(strict_types=1);

// ============================================================
// Le menu qui se construit tout seul.
// Rien n'est écrit en dur : les liens viennent des pages déclarées
// (src/Pages/routes.php), des modules dont la personne fait partie,
// et des briques cochées pour le module en cours.
//
// Dans le menu, chacun voit SES modules. Un admin voit en plus une
// section « Autres modules » : tous les modules dont il ne fait pas
// partie, en un clic (demande de Shirel : passer par Administration
// était trop long).
// ============================================================

/**
 * Tout ce dont le layout a besoin pour dessiner le menu.
 * Chaque lien : ['titre' => ..., 'url' => ..., 'icone' => ..., 'actif' => bool]
 */
function menu_membre(array $membre): array
{
    $chemin = contexte('chemin') ?? '/';
    $module_actuel = contexte('module');

    $menu = [
        'communs'        => [],   // Tableau de bord, Calendrier, Fichiers...
        'mes_modules'    => [],
        'autres_modules' => [],   // admins seulement
        'administration' => null,
        'mon_compte'     => null,
        'onglets'        => $module_actuel ? onglets_module($membre, $module_actuel) : [],
    ];

    // Pages communes marquées 'menu' dans routes.php
    foreach (routes_communes() as $url => $route) {
        if (!isset($route['menu']) || !route_disponible($route)) {
            continue;
        }
        if ($route['acces'] === 'admin' && !est_admin($membre)) {
            continue;
        }
        if (isset($route['brique']) && !route_visible($route, $membre)) {
            continue;
        }
        $lien = [
            'titre' => $route['menu']['titre'],
            'url'   => '/' . $url,
            'icone' => $route['menu']['icone'],
            // actif aussi sur les sous-pages (ex. /mon-compte/modules)
            'actif' => $chemin === '/' . $url || str_starts_with($chemin, '/' . $url . '/'),
        ];
        // Mon compte est rangé à part (initiales en haut, bas du menu)
        if ($url === 'mon-compte') {
            $menu['mon_compte'] = $lien;
        } else {
            $menu['communs'][] = $lien;
        }
    }

    // Modules
    foreach (mes_modules($membre) as $module) {
        $lien = [
            'titre' => $module['nom'],
            'url'   => url_module($module['slug']),
            'icone' => $module['type'] === 'groupe' ? 'groupe' : 'module',
            'actif' => $module_actuel !== null && $module_actuel['id'] === $module['id'],
        ];

        // Badge de notifications : nombre de demandes en attente pour ce module
        // (seulement pour les services que la personne gère)
        if ($module['type'] === 'service' && peut_decider_demande($membre, $module['id'])) {
            $lien['notifications'] = demandes_du_module_count($module['id']);
        }

        if ($module['type'] === 'administration') {
            $lien['icone'] = 'reglages';
            $lien['notifications'] = demandes_en_attente_count($membre);
            $menu['administration'] = $lien;
        } else {
            $menu['mes_modules'][] = $lien;
        }
    }

    // Admins : les modules dont ils ne font pas partie, accessibles directement
    if (est_admin($membre)) {
        $les_miens = array_column(mes_modules($membre), 'id');
        $tous = base()->query("SELECT id, nom, slug, type FROM modules WHERE type <> 'administration' ORDER BY ordre, nom")->fetchAll();
        foreach ($tous as $module) {
            if (in_array($module['id'], $les_miens, true)) {
                continue;
            }
            $menu['autres_modules'][] = [
                'titre' => $module['nom'],
                'url'   => url_module($module['slug']),
                'icone' => $module['type'] === 'groupe' ? 'groupe' : 'module',
                'actif' => $module_actuel !== null && $module_actuel['id'] === $module['id'],
            ];
        }
    }

    return $menu;
}

/**
 * Les onglets d'un module = ses briques cochées, si la personne a
 * le droit d'ouvrir leur page principale.
 */
function onglets_module(array $membre, array $module): array
{
    $brique_active = contexte('brique');
    $onglets = [];

    foreach (briques_du_module($module) as $code => $fiche) {
        $page_principale = $fiche['pages'][''] ?? null;
        if ($page_principale === null || !brique_permise_dans($fiche, $module)
            || !a_le_niveau($membre, $module, $page_principale['niveau'])) {
            continue;
        }
        // Une brique « lien » ('lien_externe' dans sa fiche) : l'onglet mène à un autre
        // site, ouvert dans un nouvel onglet du navigateur (Ekklesia reste ouvert)
        $externe_brut = $fiche['lien_externe'] ?? null;
        $externe = (is_string($externe_brut) && trim($externe_brut) !== '') ? trim($externe_brut) : null;
        $onglets[] = [
            'titre'   => $fiche['nom'],
            'url'     => $externe ?? url_module($module['slug'], $code),
            'actif'   => $code === $brique_active,
            'externe' => $externe !== null,
        ];
    }

    return $onglets;
}

/**
 * Les onglets de Mon compte : ceux du noyau, puis ceux que les briques
 * ajoutent ('onglet_compte' dans leurs pages communes), si la personne
 * est concernée. Ex : « Mes indisponibilités » vient du Planning.
 */
function onglets_compte(array $membre): array
{
    $chemin = contexte('chemin') ?? '';
    $onglets = [
        ['titre' => 'Mes informations', 'url' => '/mon-compte'],
        ['titre' => 'Mes modules',      'url' => '/mon-compte/modules'],
    ];
    foreach (routes_communes() as $url => $route) {
        if (isset($route['onglet_compte']) && route_visible($route, $membre)) {
            $onglets[] = ['titre' => $route['onglet_compte'], 'url' => '/' . $url];
        }
    }
    foreach ($onglets as &$onglet) {
        $onglet['actif'] = $chemin === $onglet['url'];
    }
    unset($onglet);
    return $onglets;
}

/**
 * Les initiales affichées en haut à droite. Ex : Shirel Desmelliers → SD
 */
function initiales(array $membre): string
{
    return mb_strtoupper(mb_substr($membre['prenom'], 0, 1) . mb_substr($membre['nom'], 0, 1));
}
