<?php
declare(strict_types=1);

// ============================================================
// Logique de la brique Comptes.
// Les comptes ne dépendent d'aucun module (un membre peut être dans
// plusieurs) : ces fonctions ne reçoivent donc pas d'id de module.
// Les demandes pour rejoindre un service sont dans le noyau
// (src/Noyau/membres.php) : la brique Membres en aura besoin aussi.
// ============================================================

/**
 * Les comptes actifs, par ordre alphabétique, les admins en tête.
 */
function comptes_actifs(): array
{
    return base()->query(
        "SELECT id, prenom, nom, email, telephone, est_admin
         FROM membres WHERE statut = 'actif'
         ORDER BY est_admin DESC, nom, prenom"
    )->fetchAll();
}

/**
 * Valide un compte en attente.
 * Les groupes cochés à l'inscription sont rejoints tout de suite ;
 * les services restent en demande jusqu'à l'accord de leur responsable
 * (décision du plan). Renvoie true, ou un message d'erreur.
 */
function comptes_valider(int $membre_id, int $admin_id): true|string
{
    $base = base();
    $base->beginTransaction();
    try {
        $req = $base->prepare("UPDATE membres SET statut = 'actif', valide_le = NOW() WHERE id = ? AND statut = 'en_attente'");
        $req->execute([$membre_id]);
        if ($req->rowCount() === 0) {
            $base->rollBack();
            return 'Ce compte n\'est plus en attente (déjà validé ou supprimé).';
        }

        $base->prepare(
            "UPDATE module_membres mm JOIN modules m ON m.id = mm.module_id
             SET mm.statut = 'accepte', mm.decide_le = NOW(), mm.decide_par = ?
             WHERE mm.membre_id = ? AND mm.statut = 'demande' AND m.type = 'groupe'"
        )->execute([$admin_id, $membre_id]);

        $base->commit();
    } catch (Throwable $erreur) {
        $base->rollBack();
        throw $erreur;
    }
    return true;
}

/**
 * Refuse une inscription (quelqu'un qui n'est pas de l'église) :
 * le compte en attente est supprimé avec ses demandes. Un compte déjà
 * validé ne peut pas être supprimé ici, par sécurité contre une erreur de clic.
 */
function comptes_refuser(int $membre_id): true|string
{
    $req = base()->prepare("DELETE FROM membres WHERE id = ? AND statut = 'en_attente'");
    $req->execute([$membre_id]);
    return $req->rowCount() === 1 ? true : 'Ce compte n\'est plus en attente.';
}

/**
 * Donne ou retire le droit d'admin. On refuse de retirer le dernier admin :
 * plus personne ne pourrait valider les comptes ni gérer Ekklesia.
 */
function comptes_changer_admin(int $membre_id, bool $admin): true|string
{
    $req = base()->prepare("SELECT est_admin FROM membres WHERE id = ? AND statut = 'actif'");
    $req->execute([$membre_id]);
    $actuel = $req->fetchColumn();
    if ($actuel === false) {
        return 'Compte introuvable.';
    }
    if (!$admin && (int) $actuel === 1 && nombre_admins() <= 1) {
        return 'C\'est le dernier admin : nomme d\'abord quelqu\'un d\'autre.';
    }

    base()->prepare('UPDATE membres SET est_admin = ? WHERE id = ?')->execute([$admin ? 1 : 0, $membre_id]);
    return true;
}
