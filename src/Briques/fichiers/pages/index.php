<?php
declare(strict_types=1);

// ============================================================
// L'onglet Fichiers d'un module : son dossier (?dossier=12 : un sous-dossier).
// Le gardien a vérifié que la personne fait partie du module.
//
// Dans Administration, trois rubriques (?vue=…) :
//   verifier  les fichiers déposés à vérifier (admins)
//   dossier   le dossier de l'Administration (admins et responsables)
//   reglages  le seuil au-delà duquel un dépôt attend l'accord d'un admin (admins)
// ============================================================

$dossier_id = (int) ($_GET['dossier'] ?? 0) ?: null;

if ($module['type'] === 'administration') {
    $admin = est_admin($membre);
    $vue = $_GET['vue'] ?? ($admin && !$dossier_id ? 'verifier' : 'dossier');
    if (!in_array($vue, ['verifier', 'dossier', 'reglages'], true) || ($vue !== 'dossier' && !$admin)) {
        $vue = 'dossier';
    }
    $adresse = url_module($module['slug'], 'fichiers');

    // Approuver ou supprimer un fichier à vérifier ; changer le seuil (admins)
    if (in_array(champ('action'), ['approuver', 'supprimer_verifier', 'seuil'], true)) {
        if (!$admin) {
            page_erreur(403);
        }
        if (champ('action') === 'approuver') {
            fichiers_approuver((int) champ('cible'), (int) $membre['id']);
            message_flash('Fichier approuvé.');
        } elseif (champ('action') === 'supprimer_verifier') {
            $resultat = fichiers_supprimer_a_verifier((int) champ('cible'));
            message_flash($resultat === true ? 'Fichier supprimé.' : $resultat, $resultat === true ? 'succes' : 'erreur');
        } else {
            $seuil = (int) champ('seuil');
            if ($seuil < 1) {
                message_flash('Indique un nombre de Mo (1 au minimum).', 'erreur');
            } else {
                enregistrer_parametre('fichiers_seuil_mo', (string) $seuil);
                message_flash('Seuil enregistré : au-delà de ' . $seuil . ' Mo, un fichier attendra l\'accord d\'un admin.');
            }
        }
        rediriger($adresse . '?vue=' . (champ('action') === 'seuil' ? 'reglages' : 'verifier'));
    }

    if ($vue === 'dossier') {
        fichiers_traiter_actions($membre, $module, $dossier_id);
    }

    afficher_page_brique('Fichiers', 'administration', [
        'vue'          => $vue,
        'admin'        => $admin,
        'nb_verifier'  => $admin ? fichiers_nombre_a_verifier() : 0,
        'a_verifier'   => $vue === 'verifier' ? fichiers_a_verifier() : [],
        'seuil_mo'     => fichiers_seuil_mo(),
        'vue_dossier'  => $vue === 'dossier' ? fichiers_vue_dossier($membre, $module, $dossier_id) : null,
    ]);
    return;
}

fichiers_traiter_actions($membre, $module, $dossier_id);
afficher_page_brique('Fichiers', 'dossier', fichiers_vue_dossier($membre, $module, $dossier_id));
