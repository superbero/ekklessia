<?php
declare(strict_types=1);

// ============================================================
// Page Import Setly — Import partiel des chants
// ============================================================

// Titre de la page
$titre_page = 'Import Setly';

// Vérification des droits admin
$membre = membre_connecte() ?? null;
if ($membre === null || !est_admin($membre)) {
    header('Location: ' . url_module('louange', 'catalogue'), true, 302);
    exit;
}

// Traitement de l'import
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['lancer_import'])) {
    $setly_dump = $_POST['setly_dump'] ?? '';
    if (!empty($setly_dump)) {
        // TODO: Traiter le dump SQL Setly
        $message = 'Import Setly en cours...';
        $type = 'info';
    } else {
        $message = 'Veuillez déposer un fichier dump SQL Setly.';
        $type = 'erreur';
    }
}
?>
<div class="module-tete">
    <h1>Import Setly</h1>
    <p class="aide">Déposez un fichier dump SQL Setly pour importer les chants avec leurs versions et pièces jointes.</p>
</div>

<div class="formulaire-import">
    <h2>Déposer le dump SQL Setly</h2>
    <p>Le fichier doit contenir les tables : chants, versions_chant, accords_version, pieces_jointes</p>

    <?php if (isset($message)): ?>
        <p class="message message-<?= e($type) ?>"><?= e($message) ?></p>
    <?php endif; ?>

    <form method="post" enctype="multipart/form-data">
        <div class="form-group">
            <label for="setly_dump">Fichier dump SQL</label>
            <input type="file" name="setly_dump" id="setly_dump" accept=".sql,.sql.gz">
        </div>
        <button type="submit" name="lancer_import" class="bouton">Lancer l'import</button>
    </form>

    <hr>

    <h2>Informations sur l'import</h2>
    <ul>
        <li>Les chants avec `statut = 'valide'` seront importés</li>
        <li>Les versions, accords et pièces jointes seront également importés</li>
        <li>Les doublons seront mis à jour</li>
        <li>L'import peut prendre du temps selon la taille du fichier</li>
    </ul>
</div>

<?php echo bas_haut(); ?>