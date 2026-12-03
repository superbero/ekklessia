<?php
declare(strict_types=1);

// ============================================================
// Les droits : « cette personne a-t-elle le droit de voir ça ? »
// Seul le gardien (routeur.php) appelle ces fonctions avant d'ouvrir
// une page ; aucune page ne vérifie les droits elle-même.
//
// Trois niveaux, du plus petit au plus grand :
//   'membre'      → fait partie du module
//   'responsable' → responsable de ce module
//   'admin'       → admin d'Ekklesia (a tous les droits partout)
// ============================================================

const NIVEAUX = ['membre' => 1, 'responsable' => 2, 'admin' => 3];

function est_admin(array $membre): bool
{
    return (bool) $membre['est_admin'];
}

/**
 * Cherche un module par son slug (le nom dans l'URL). Renvoie null s'il n'existe pas.
 */
function module_par_slug(string $slug): ?array
{
    $req = base()->prepare('SELECT id, nom, slug, type, ordre FROM modules WHERE slug = ?');
    $req->execute([$slug]);
    return $req->fetch() ?: null;
}

/**
 * Le rôle d'un membre dans un module : 'responsable', 'membre' ou null
 * s'il n'en fait pas partie (une demande en attente ou refusée ne compte pas).
 */
function role_dans_module(array $membre, array $module): ?string
{
    if ($module['type'] === 'administration') {
        // Personne n'est inscrit dans Administration : on calcule.
        // Un responsable y entre comme simple membre ; ce qu'il y voit
        // sera limité à son service par les pages elles-mêmes.
        return (est_admin($membre) || est_responsable_quelque_part($membre)) ? 'membre' : null;
    }

    $req = base()->prepare(
        "SELECT role FROM module_membres
         WHERE module_id = ? AND membre_id = ? AND statut = 'accepte'"
    );
    $req->execute([$module['id'], $membre['id']]);
    $role = $req->fetchColumn();

    return $role === false ? null : $role;
}

function est_responsable_quelque_part(array $membre): bool
{
    $req = base()->prepare(
        "SELECT 1 FROM module_membres
         WHERE membre_id = ? AND role = 'responsable' AND statut = 'accepte'
         LIMIT 1"
    );
    $req->execute([$membre['id']]);
    return $req->fetchColumn() !== false;
}

/**
 * Le membre a-t-il au moins le niveau demandé dans ce module ?
 * Ex : a_le_niveau($marie, $media, 'responsable')
 */
function a_le_niveau(array $membre, array $module, string $niveau_demande): bool
{
    if (!array_key_exists($niveau_demande, NIVEAUX)) {
        // Une faute de frappe dans brique.php ne doit pas ouvrir la page
        // à tout le monde : on refuse et on le signale (leçon n°3)
        throw new LogicException("Niveau de droit inconnu : $niveau_demande");
    }

    if (est_admin($membre)) {
        return true;
    }

    $role = role_dans_module($membre, $module);
    if ($role === null) {
        return false;
    }

    return NIVEAUX[$role] >= NIVEAUX[$niveau_demande];
}

/**
 * La brique est-elle cochée pour ce module ?
 */
function brique_active(array $module, string $brique): bool
{
    $req = base()->prepare('SELECT 1 FROM module_briques WHERE module_id = ? AND brique = ?');
    $req->execute([$module['id'], $brique]);
    return $req->fetchColumn() !== false;
}
