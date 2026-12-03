<?php
declare(strict_types=1);

// ============================================================
// L'appel d'un groupe, pour un jour.
// Un moniteur : aujourd'hui seulement, et seulement le groupe dont il tient
// le poste dans le Planning aujourd'hui. Le responsable et les admins :
// tous les groupes, et n'importe quel jour passé (?date=…) pour corriger.
// ============================================================

$module_id = (int) $module['id'];
$gestion = peut_gerer_membres($membre, $module);
$aujourdhui = date('Y-m-d');

$date = $gestion ? (string) ($_POST['date'] ?? $_GET['date'] ?? $aujourdhui) : $aujourdhui;
if (!enfants_date_valable($date) || $date > $aujourdhui) {
    $date = $aujourdhui;
}

$groupes = enfants_groupes_appelables($membre, $module, $date, $gestion);
$adresse = fn(?int $groupe_id) => url_module($module['slug'], 'enfants', 'appel')
    . '?' . http_build_query(array_filter(['date' => $date !== $aujourdhui ? $date : null, 'groupe' => $groupe_id]));

// Le groupe affiché : celui demandé, s'il est permis, sinon le premier
$demande = (int) ($_POST['groupe_id'] ?? $_GET['groupe'] ?? 0);
$groupe = null;
foreach ($groupes as $g) {
    if ($groupe === null || (int) $g['id'] === $demande) {
        $groupe = $g;
    }
    if ((int) $g['id'] === $demande) {
        break;
    }
}

if (champ('action') === 'enregistrer') {
    // Le groupe envoyé doit être un de ceux que la personne a le droit d'appeler
    if ($groupe === null || (int) $groupe['id'] !== $demande) {
        page_erreur(403);
    }
    $presents = array_map('intval', (array) ($_POST['presents'] ?? []));
    enfants_enregistrer_appel($module_id, $groupe, $date, $presents, (int) $membre['id']);
    message_flash('Appel enregistré pour ' . $groupe['nom'] . ' : ' . count($presents) . ' présent' . (count($presents) > 1 ? 's' : '') . '.');
    rediriger($adresse((int) $groupe['id']));
}

$appel = $groupe !== null ? enfants_appel($module_id, (int) $groupe['id'], $date) : null;

afficher_page_brique('Appel', 'appel', [
    'gestion'    => $gestion,
    'date'       => $date,
    'aujourdhui' => $aujourdhui,
    'groupes'    => $groupes,
    'groupe'     => $groupe,
    'appel'      => $appel,
    'liste'      => $groupe !== null ? enfants_liste_appel($module_id, (int) $groupe['id'], $appel) : [],
    'adresse'    => $adresse,
    'a_des_groupes' => enfants_groupes($module_id) !== [],
]);
