<?php
declare(strict_types=1);

// ============================================================
// Page Gestion des versions — Transpositions, médleys
// ============================================================

// Titre de la page
$titre_page = 'Versions';

// Récupération de l'ID du chant
$id_chant = reglage('id_chant') ?? null;
if ($id_chant === null) {
    echo '<p>Aucun chant spécifié.</p>';
    echo bas_haut();
    exit;
}

// Récupération des versions existantes
$module = module_par_slug((string) reglage('service_louange', ''));
if ($module === null) {
    echo '<p>Module Louange non trouvé.</p>';
    echo bas_haut();
    exit;
}

// Requête pour obtenir les versions du chant
$req = base()->prepare(
    'SELECT v.*, u.nom as auteur_nom FROM versions_chant v
     LEFT JOIN membres u ON v.membre_id = u.id
     WHERE v.chant_id = ?
     ORDER BY v.ordre, v.created_at'
);
$req->execute([$id_chant]);
$versions = $req->fetchAll();

// Récupération des transpositions disponibles
$req2 = base()->prepare(
    'SELECT * FROM transpositions WHERE actif = 1 ORDER BY nom'
);
$req2->execute();
$transpositions = $req2->fetchAll();
?>
<div class="module-tete">
    <h1>Versions de <?= e($id_chant ? 'chants') : '' ?></h1>
</div>

<div class="formulaire-versions">
    <h2>Versions existantes</h2>
    <ul class="liste versions">
        <?php foreach ($versions as $version): ?>
            <li>
                <span class="titre-version"><?= e($version['nom']) ?></span>
                <span class="tonale"><?= e($version['tonalite'] ?? 'Non définie') ?></span>
                <a class="bouton-lien petit" href="#">Modifier</a>
                <a class="bouton-lien petit bouton-danger" href="#">Supprimer</a>
            </li>
        <?php endforeach; ?>
        <?php if (empty($versions)): ?>
            <li>Aucune version pour le moment.</li>
        <?php endif; ?>
    </ul>

    <h2>Ajouter une nouvelle version</h2>
    <form method="post" action="">
        <div class="form-group">
            <label for="nom">Nom de la version</label>
            <input type="text" name="nom" id="nom" required>
        </div>
        <div class="form-group">
            <label for="tonalite">Tonalité</label>
            <input type="text" name="tonalite" id="tonalite" placeholder="Ex: Do, Ré, Mi...">
        </div>
        <div class="form-group">
            <label for="chart_type">Type de fichier</label>
            <select name="chart_type" id="chart_type">
                <option value="structured">Structuré (accords)</option>
                <option value="lyrics">Paroles uniquement</option>
            </select>
        </div>
        <button type="submit" class="bouton">Créer la version</button>
    </form>
</div>

<div class="transpositions">
    <h2>Transpositions disponibles</h2>
    <p>Appliquer une transposition à la version actuelle :</p>
    <select name="transposition" id="transposition">
        <?php foreach ($transpositions as $transpo): ?>
            <option value="<?= e($transpo['id']) ?>"><?= e($transpo['nom']) ?> (<?= e($transpo['intervalle']) ?>)</option>
        <?php endforeach; ?>
    </select>
    <button class="bouton" onclick="appliquerTransposition()">Appliquer</button>
</div>

<?php echo bas_haut(); ?>