<?php
declare(strict_types=1);

// ============================================================
// Logique de la brique Chants (dossier setly) — agenda des volontaires
// Fonctions pour l'affichage de l'agenda et liaison avec Setly
// Règle des noms : chaque fonction commence par « setly_ »
// ============================================================

// -----------------------------------------------------------
// Agenda des volontaires : prise 'agenda_volontaires'
// -----------------------------------------------------------

/**
 * Affiche l'agenda des volontaires pour un membre donné.
 * Montre les prochains services du module Louange + lien vers l'agenda Setly.
 *
 * Signature pour la prise 'agenda_volontaires' :
 *   fonction(array $membre, string $du, string $au): ?array
 *
 * @param array $membre Informations du membre connecté
 * @param string $du    Date de début (AAAA-MM-JJ)
 * @param string $au    Date de fin (AAAA-MM-JJ)
 * @return array|null   ['titre' => ..., 'contenu' => ...] ou null
 */
function setly_agenda_volontaires(array $membre, string $du, string $au): ?array
{
    // Récupérer le module Louange depuis la config
    $module = module_par_slug((string) reglage('service_louange', ''));
    if ($module === null) {
        return null;
    }

    // Vérifier que le membre fait partie du module Louange
    if (!a_le_niveau($membre, $module, 'membre')) {
        return null;
    }

    // Récupérer les événements du Planning pour ce membre dans la période
    $resultats = contributions_module('calendrier', ['membre' => $membre, 'module' => $module]);

    $services = [];
    foreach ($resultats as $code => $evenement) {
        $date = new DateTimeImmutable($evenement['date_debut'] ?? '');
        $jour_semaine = (int) $date->format('w'); // 0 = Dimanche

        // S'intéresser principalement aux cultes du dimanche
        if ($jour_semaine !== 0) {
            continue;
        }

        $services[] = [
            'titre' => $evenement['titre'] ?? 'Culte',
            'date' => date_longue($evenement['date_debut']),
            'heure' => $evenement['heure_debut'] ? heure_courte($evenement['heure_debut']) : 'Toute la journée',
            'detail' => $evenement['description'] ?? '',
            'lien' => url_module('louage', 'chant'),
        ];
    }

    // Trier par date (plus proche d'abord)
    usort($services, function ($a, $b) {
        return strcmp($a['date'], $b['date']);
    });

    // Construire le HTML
    $contenu = '';

    if (!empty($services)) {
        $contenu .= '<div class="agenda-volontaires">';
        $contenu .= '<h3>Prochains services</h3>';
        $contenu .= '<ul class="liste">';

        foreach ($services as $service) {
            $contenu .= '<li>';
            $contenu .= '<span class="date">' . e($service['date']) . '</span>';
            if ($service['heure']) {
                $contenu .= ' · ' . e($service['heure']);
            }
            $contenu .= '</li>';
        }

        $contenu .= '</ul>';
        $contenu .= '</div>';
    }

    // Ajouter le lien vers l'agenda Setly (même s'il n'y a pas de services locaux)
    $setly_url = reglage('setly_adresse');
    if (!empty($setly_url)) {
        $contenu .= '<div class="agenda-setly">';
        $contenu .= '<p>Voir l\'agenda complet sur Setly Music :</p>';
        $contenu .= '<a href="' . e($setly_url) . '" target="_blank" rel="noopener noreferrer" class="lien-setly">';
        $contenu .= 'Setly Music ↗</a>';
        $contenu .= '</div>';
    }

    // Si rien du tout à afficher, renvoyer null
    if ($contenu === '' && empty($setly_url)) {
        return null;
    }

    return [
        'titre' => 'Agenda des volontaires',
        'contenu' => $contenu,
    ];
}

// -----------------------------------------------------------
// Fonctions utilitaires pour l'import Setly (préparées pour la bascule étape 15)
// -----------------------------------------------------------

/**
 * Valide qu'un dump SQL Setly contient les tables attendues.
 * Utilisé par la page d'import des chants Setly.
 *
 * @param string $chemin_dump Chemin vers le fichier dump SQL
 * @return bool               true si le dump est valide
 */
function setly_valider_dump(string $chemin_dump): bool
{
    if (!is_file($chemin_dump)) {
        return false;
    }

    $contenu = file_get_contents($chemin_dump);
    if ($contenu === false) {
        return false;
    }

    $tables_requises = ['chants', 'versions_chant', 'accords_version', 'pieces_jointes'];
    foreach ($tables_requises as $table) {
        if (strpos($contenu, 'CREATE TABLE IF NOT EXISTS ' . $table) === false
            && strpos($contenu, 'CREATE TABLE ' . $table) === false) {
            return false;
        }
    }

    return true;
}