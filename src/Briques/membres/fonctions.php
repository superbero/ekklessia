<?php
declare(strict_types=1);

// ============================================================
// Logique de la brique Membres.
// Chaque fonction reçoit l'id du module en premier et ne touche
// qu'aux données de ce module (règle des briques).
// Les demandes et le retrait d'un membre sont dans le noyau
// (src/Noyau/membres.php) : Administration et Mon compte s'en servent aussi.
// ============================================================

/**
 * Les membres du module : les responsables en tête (décision du plan),
 * puis par nom. Chacun avec les étiquettes que les autres briques du
 * module veulent montrer à côté de son nom (ex. ses postes, via le Planning).
 */
function membres_liste(array $module): array
{
    $req = base()->prepare(
        "SELECT mb.id, mb.prenom, mb.nom, mm.role
         FROM module_membres mm JOIN membres mb ON mb.id = mm.membre_id
         WHERE mm.module_id = ? AND mm.statut = 'accepte' AND mb.statut = 'actif'
         ORDER BY mm.role = 'responsable' DESC, mb.nom, mb.prenom"
    );
    $req->execute([$module['id']]);
    $membres = $req->fetchAll();

    // Étiquettes de toutes les briques branchées, fusionnées par personne
    $etiquettes = [];
    foreach (contributions_module('etiquettes_membres', $module) as $par_membre) {
        foreach ($par_membre as $membre_id => $liste) {
            $etiquettes[(int) $membre_id] = array_merge($etiquettes[(int) $membre_id] ?? [], $liste);
        }
    }

    foreach ($membres as &$personne) {
        $personne['etiquettes'] = $etiquettes[(int) $personne['id']] ?? [];
    }
    unset($personne);

    return $membres;
}

/**
 * Dans le module Administration, personne n'est inscrit : on liste les admins
 * et les responsables, avec les services dont chacun est responsable.
 */
function membres_liste_administration(): array
{
    $personnes = base()->query(
        "SELECT mb.id, mb.prenom, mb.nom, mb.est_admin
         FROM membres mb
         WHERE mb.statut = 'actif' AND (mb.est_admin = 1 OR EXISTS (
             SELECT 1 FROM module_membres mm JOIN modules m ON m.id = mm.module_id
             WHERE mm.membre_id = mb.id AND mm.role = 'responsable' AND mm.statut = 'accepte' AND m.type = 'service'))
         ORDER BY mb.est_admin DESC, mb.nom, mb.prenom"
    )->fetchAll();

    $services = base()->query(
        "SELECT mm.membre_id, m.nom FROM module_membres mm JOIN modules m ON m.id = mm.module_id
         WHERE mm.role = 'responsable' AND mm.statut = 'accepte' AND m.type = 'service'
         ORDER BY m.ordre, m.nom"
    )->fetchAll();
    $services_par_membre = [];
    foreach ($services as $ligne) {
        $services_par_membre[(int) $ligne['membre_id']][] = $ligne['nom'];
    }

    foreach ($personnes as &$personne) {
        $personne['services'] = $services_par_membre[$personne['id']] ?? [];
    }
    unset($personne);

    return $personnes;
}
