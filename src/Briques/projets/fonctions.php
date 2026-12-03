<?php
declare(strict_types=1);

// ============================================================
// Brique Projets : la logique (requêtes, vérifications).
// Chaque fonction qui touche aux données reçoit l'id du module en premier
// et filtre dessus (règle des données) : un projet de la Coordination
// ne peut pas être modifié depuis l'Éducation chrétienne, même en
// trafiquant le formulaire.
// ============================================================

const PROJETS_ETATS = [
    'pas_commence' => 'Pas commencé',
    'en_cours'     => 'En cours',
    'fait'         => 'Fait',
];

const PROJETS_LONGUEUR_TITRE = 150;
const PROJETS_LONGUEUR_NOTES = 5000;
const PROJETS_LONGUEUR_TACHE = 255;

// Les tâches pas faites d'abord, les plus urgentes en haut ; celles sans
// date ensuite ; les faites tout en bas, rayées.
const PROJETS_ORDRE_TACHES = "t.etat = 'fait', t.echeance IS NULL, t.echeance, t.id";

// ------------------------------------------------------------
// Projets (modules ordinaires)
// ------------------------------------------------------------

/**
 * Les projets du module, du plus récent au plus ancien, chacun avec ses
 * tâches ('taches'). $archives : les projets archivés au lieu des autres.
 */
function projets_lister(int $module_id, bool $archives): array
{
    $req = base()->prepare(
        'SELECT id, titre, notes, archive, archive_le FROM projets
         WHERE module_id = ? AND archive = ?
         ORDER BY ' . ($archives ? 'archive_le DESC, id DESC' : 'cree_le DESC, id DESC')
    );
    $req->execute([$module_id, $archives ? 1 : 0]);
    $projets = $req->fetchAll();
    if ($projets === []) {
        return [];
    }

    $ids = array_column($projets, 'id');
    $marques = implode(',', array_fill(0, count($ids), '?'));
    $req = base()->prepare(
        "SELECT t.id, t.projet_id, t.texte, t.qui_id, t.echeance, t.etat,
                CONCAT(mb.prenom, ' ', mb.nom) AS qui
         FROM projets_taches t
         LEFT JOIN membres mb ON mb.id = t.qui_id
         WHERE t.module_id = ? AND t.projet_id IN ($marques)
         ORDER BY " . PROJETS_ORDRE_TACHES
    );
    $req->execute([$module_id, ...$ids]);

    $taches = [];
    foreach ($req->fetchAll() as $tache) {
        $taches[(int) $tache['projet_id']][] = $tache;
    }
    foreach ($projets as &$projet) {
        $projet['taches'] = $taches[(int) $projet['id']] ?? [];
    }
    unset($projet);   // sinon la référence resterait attachée au dernier projet
    return $projets;
}

/**
 * Un projet du module, ou null s'il n'existe pas ici.
 */
function projets_projet(int $module_id, int $projet_id): ?array
{
    $req = base()->prepare('SELECT id, titre, notes, archive FROM projets WHERE id = ? AND module_id = ?');
    $req->execute([$projet_id, $module_id]);
    return $req->fetch() ?: null;
}

function projets_erreur_titre(string $titre): ?string
{
    if ($titre === '') {
        return 'Donne un nom au projet.';
    }
    if (mb_strlen($titre) > PROJETS_LONGUEUR_TITRE) {
        return 'Le nom du projet est trop long (' . PROJETS_LONGUEUR_TITRE . ' caractères au plus).';
    }
    return null;
}

/**
 * Crée un projet vide. Renvoie son id, ou le message d'erreur.
 */
function projets_creer(int $module_id, string $titre, int $par): int|string
{
    if ($erreur = projets_erreur_titre($titre)) {
        return $erreur;
    }
    $req = base()->prepare("INSERT INTO projets (module_id, titre, notes, cree_par) VALUES (?, ?, '', ?)");
    $req->execute([$module_id, $titre, $par]);
    return (int) base()->lastInsertId();
}

/**
 * Change le nom et les notes d'un projet.
 */
function projets_modifier(int $module_id, int $projet_id, string $titre, string $notes): true|string
{
    if ($erreur = projets_erreur_titre($titre)) {
        return $erreur;
    }
    if (mb_strlen($notes) > PROJETS_LONGUEUR_NOTES) {
        return 'Les notes sont trop longues (' . PROJETS_LONGUEUR_NOTES . ' caractères au plus).';
    }
    $req = base()->prepare('UPDATE projets SET titre = ?, notes = ? WHERE id = ? AND module_id = ?');
    $req->execute([$titre, $notes, $projet_id, $module_id]);
    return true;
}

/**
 * Archive ou désarchive un projet. Rien n'est effacé : un projet archivé
 * passe seulement dans la liste des archives.
 */
function projets_archiver(int $module_id, int $projet_id, bool $archiver): void
{
    $req = base()->prepare(
        'UPDATE projets SET archive = ?, archive_le = ' . ($archiver ? 'NOW()' : 'NULL') . ' WHERE id = ? AND module_id = ?'
    );
    $req->execute([$archiver ? 1 : 0, $projet_id, $module_id]);
}

/**
 * Supprime un projet et ses tâches (la base les efface avec lui).
 */
function projets_supprimer(int $module_id, int $projet_id): void
{
    $req = base()->prepare('DELETE FROM projets WHERE id = ? AND module_id = ?');
    $req->execute([$projet_id, $module_id]);
}

/**
 * Les membres du module, pour choisir « qui » fait une tâche.
 */
function projets_membres(int $module_id): array
{
    $req = base()->prepare(
        "SELECT mb.id, mb.prenom, mb.nom
         FROM module_membres mm JOIN membres mb ON mb.id = mm.membre_id
         WHERE mm.module_id = ? AND mm.statut = 'accepte' AND mb.statut = 'actif'
         ORDER BY mb.prenom, mb.nom"
    );
    $req->execute([$module_id]);
    return $req->fetchAll();
}

// ------------------------------------------------------------
// Tâches (des projets et des services)
// ------------------------------------------------------------

/**
 * Une tâche du module, ou null si elle n'existe pas ici.
 */
function projets_tache(int $module_id, int $tache_id): ?array
{
    $req = base()->prepare('SELECT id, projet_id, service_id, texte, qui_id, echeance, etat FROM projets_taches WHERE id = ? AND module_id = ?');
    $req->execute([$tache_id, $module_id]);
    return $req->fetch() ?: null;
}

/**
 * Vérifie ce qui a été tapé pour une tâche et le remet au propre.
 * Renvoie ['texte' => …, 'qui_id' => ?int, 'echeance' => ?'AAAA-MM-JJ'],
 * ou le message d'erreur. $qui : l'id choisi (0 = personne).
 */
function projets_preparer_tache(int $module_id, string $texte, int $qui, string $echeance): array|string
{
    if ($texte === '') {
        return 'Écris ce qu\'il y a à faire.';
    }
    if (mb_strlen($texte) > PROJETS_LONGUEUR_TACHE) {
        return 'La tâche est trop longue (' . PROJETS_LONGUEUR_TACHE . ' caractères au plus).';
    }

    // On n'accepte que quelqu'un du module : pas un id glissé dans le formulaire
    $qui_id = null;
    if ($qui > 0) {
        if (!in_array($qui, array_map('intval', array_column(projets_membres($module_id), 'id')), true)) {
            return 'Cette personne ne fait pas partie du module.';
        }
        $qui_id = $qui;
    }

    $date = null;
    if ($echeance !== '') {
        // Le champ date du navigateur envoie AAAA-MM-JJ ; on vérifie que la date existe vraiment
        $lue = DateTimeImmutable::createFromFormat('!Y-m-d', $echeance);
        if ($lue === false || $lue->format('Y-m-d') !== $echeance) {
            return 'Cette date n\'est pas valable.';
        }
        $date = $echeance;
    }

    return ['texte' => $texte, 'qui_id' => $qui_id, 'echeance' => $date];
}

/**
 * Ajoute une tâche à un projet du module.
 */
function projets_ajouter_tache(int $module_id, int $projet_id, string $texte, int $qui, string $echeance, int $par): true|string
{
    if (projets_projet($module_id, $projet_id) === null) {
        return 'Ce projet n\'existe plus.';
    }
    $tache = projets_preparer_tache($module_id, $texte, $qui, $echeance);
    if (is_string($tache)) {
        return $tache;
    }
    $req = base()->prepare(
        'INSERT INTO projets_taches (module_id, projet_id, texte, qui_id, echeance, cree_par) VALUES (?, ?, ?, ?, ?, ?)'
    );
    $req->execute([$module_id, $projet_id, $tache['texte'], $tache['qui_id'], $tache['echeance'], $par]);
    return true;
}

/**
 * Ajoute une tâche pour les responsables d'un service (dans Administration).
 * Personne n'est désigné : c'est le service qui est visé.
 */
function projets_ajouter_tache_service(int $module_id, int $service_id, string $texte, string $echeance, int $par): true|string
{
    if (!in_array($service_id, array_map('intval', array_column(projets_services(), 'id')), true)) {
        return 'Ce service n\'existe plus.';
    }
    $tache = projets_preparer_tache($module_id, $texte, 0, $echeance);
    if (is_string($tache)) {
        return $tache;
    }
    $req = base()->prepare(
        'INSERT INTO projets_taches (module_id, service_id, texte, echeance, cree_par) VALUES (?, ?, ?, ?, ?)'
    );
    $req->execute([$module_id, $service_id, $tache['texte'], $tache['echeance'], $par]);
    return true;
}

/**
 * Change le texte, qui et la date limite d'une tâche.
 */
function projets_modifier_tache(int $module_id, int $tache_id, string $texte, int $qui, string $echeance): true|string
{
    $tache = projets_preparer_tache($module_id, $texte, $qui, $echeance);
    if (is_string($tache)) {
        return $tache;
    }
    $req = base()->prepare('UPDATE projets_taches SET texte = ?, qui_id = ?, echeance = ? WHERE id = ? AND module_id = ?');
    $req->execute([$tache['texte'], $tache['qui_id'], $tache['echeance'], $tache_id, $module_id]);
    return true;
}

function projets_changer_etat(int $module_id, int $tache_id, string $etat): true|string
{
    if (!isset(PROJETS_ETATS[$etat])) {
        return 'Statut inconnu.';
    }
    $req = base()->prepare('UPDATE projets_taches SET etat = ? WHERE id = ? AND module_id = ?');
    $req->execute([$etat, $tache_id, $module_id]);
    return true;
}

function projets_supprimer_tache(int $module_id, int $tache_id): void
{
    $req = base()->prepare('DELETE FROM projets_taches WHERE id = ? AND module_id = ?');
    $req->execute([$tache_id, $module_id]);
}

/**
 * Événement : quelqu'un quitte le module. Ses tâches restent (le travail
 * est toujours à faire), mais plus personne n'est désigné.
 */
function projets_quand_quitte_module(int $module_id, int $membre_id): void
{
    $req = base()->prepare('UPDATE projets_taches SET qui_id = NULL WHERE module_id = ? AND qui_id = ?');
    $req->execute([$module_id, $membre_id]);
}

// ------------------------------------------------------------
// Administration : la to-do des responsables, par service
// ------------------------------------------------------------

/**
 * Tous les services, dans l'ordre du menu, avec les noms de leurs
 * responsables (« Marie Lefèvre, Jean Dupont » ou '').
 */
function projets_services(): array
{
    return base()->query(
        "SELECT m.id, m.nom, m.slug,
                COALESCE(GROUP_CONCAT(CONCAT(mb.prenom, ' ', mb.nom) ORDER BY mb.prenom SEPARATOR ', '), '') AS responsables
         FROM modules m
         LEFT JOIN module_membres mm ON mm.module_id = m.id AND mm.role = 'responsable' AND mm.statut = 'accepte'
         LEFT JOIN membres mb ON mb.id = mm.membre_id AND mb.statut = 'actif'
         WHERE m.type = 'service'
         GROUP BY m.id, m.nom, m.slug, m.ordre
         ORDER BY m.ordre, m.nom"
    )->fetchAll();
}

/**
 * Les services dont la personne voit les tâches : tous pour un admin,
 * les siens pour un responsable (jamais ceux des autres, décision du plan).
 */
function projets_services_suivis(array $membre): array
{
    $services = projets_services();
    if (est_admin($membre)) {
        return $services;
    }
    $les_siens = services_geres_par($membre);
    return array_values(array_filter($services, fn($s) => in_array((int) $s['id'], $les_siens, true)));
}

/**
 * Les tâches de ces services, rangées par service : [service_id => [tâches]].
 * $seulement_a_faire : sans les tâches faites (pour le Tableau de bord).
 */
function projets_taches_services(int $module_id, array $services_ids, bool $seulement_a_faire = false): array
{
    if ($services_ids === []) {
        return [];
    }
    $marques = implode(',', array_fill(0, count($services_ids), '?'));
    $req = base()->prepare(
        "SELECT t.id, t.service_id, t.texte, t.echeance, t.etat
         FROM projets_taches t
         WHERE t.module_id = ? AND t.service_id IN ($marques)" . ($seulement_a_faire ? " AND t.etat <> 'fait'" : '') . '
         ORDER BY ' . PROJETS_ORDRE_TACHES
    );
    $req->execute([$module_id, ...$services_ids]);

    $resultat = [];
    foreach ($req->fetchAll() as $tache) {
        $resultat[(int) $tache['service_id']][] = $tache;
    }
    return $resultat;
}

/**
 * Le module Administration, si la brique Projets y est cochée (sinon
 * il n'y a pas de to-do des responsables à montrer).
 */
function projets_module_administration(): ?array
{
    $module = base()->query(
        "SELECT m.id, m.nom, m.slug, m.type FROM modules m
         JOIN module_briques b ON b.module_id = m.id AND b.brique = 'projets'
         WHERE m.type = 'administration' LIMIT 1"
    )->fetch();
    return $module ?: null;
}

/**
 * L'adresse du bloc d'un service dans Administration › Projets.
 */
function projets_adresse_service(array $administration, int $service_id): string
{
    return url_module($administration['slug'], 'projets') . '#service-' . $service_id;
}

/**
 * Prise « tableau_de_bord » : les tâches pas encore faites que les admins
 * ont données aux services dont la personne est responsable.
 * Seulement depuis Administration : un projet ordinaire n'apparaît pas ici.
 */
function projets_bloc_tableau_de_bord(array $membre, array $modules): ?array
{
    $administration = null;
    foreach ($modules as $module) {
        if ($module['type'] === 'administration') {
            $administration = $module;
        }
    }
    $services_ids = services_geres_par($membre);
    if ($administration === null || $services_ids === []) {
        return null;
    }

    $taches = projets_taches_services((int) $administration['id'], $services_ids, true);
    if ($taches === []) {
        return null;
    }

    $services = array_filter(projets_services(), fn($s) => isset($taches[(int) $s['id']]));
    return [
        'titre'   => 'Mes tâches de responsable',
        'contenu' => rendre_template_brique('projets', 'tableau-de-bord', [
            'services'       => $services,
            'taches'         => $taches,
            'administration' => $administration,
        ]),
    ];
}

// ------------------------------------------------------------
// Affichage
// ------------------------------------------------------------

/**
 * Une date limite courte : « 12 déc. », avec l'année si ce n'est pas celle-ci.
 */
function projets_date_courte(string $date): string
{
    static $mois = [1 => 'janv.', 'févr.', 'mars', 'avr.', 'mai', 'juin',
                    'juil.', 'août', 'sept.', 'oct.', 'nov.', 'déc.'];
    $jour = new DateTimeImmutable($date);
    $texte = (int) $jour->format('j') . ' ' . $mois[(int) $jour->format('n')];
    return $jour->format('Y') === date('Y') ? $texte : $texte . ' ' . $jour->format('Y');
}

/**
 * La date limite est-elle dépassée (et la tâche pas faite) ?
 */
function projets_en_retard(array $tache): bool
{
    return $tache['echeance'] !== null && $tache['etat'] !== 'fait' && $tache['echeance'] < date('Y-m-d');
}
