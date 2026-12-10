<?php
declare(strict_types=1);

// ============================================================
// Page Fiche de chant — Détails, paroles, accords
// ============================================================

// Titre de la page
$titre_page = 'Chant';

// Récupération de l'ID du chant
$id_chant = reglage('id_chant') ?? null;
if ($id_chant === null) {
    // Si pas d'ID en paramètre, afficher une liste ou erreur
    $chants = []; // TODO: récupérer depuis le module
    echo '<p>Aucun chant spécifié.</p>';
    echo bas_haut();
    exit;
}

// Récupération des données du chant
$module = module_par_slug((string) reglage('service_louange', ''));
if ($module === null) {
    echo '<p>Module Louange non trouvé.</p>';
    echo bas_haut();
    exit;
}

// Requête pour obtenir les détails du chant
$req = base()->prepare(
    'SELECT c.id, c.titre, c.tonalite_originale, c.paroles, c.accords, c.setly_chant_id,
            (SELECT GROUP_CONCAT(t.nom) FROM tags t JOIN chant_tags ct ON t.id = ct.tag_id WHERE ct.chant_id = c.id) AS tags_noms
     FROM chants c
     WHERE c.id = ? AND c.module_id = ?'
);
$req->execute([$id_chant, $module['id']]);
$chant = $req->fetch();

if ($chant === false) {
    echo '<p>Chant introuvable.</p>';
    echo bas_haut();
    exit;
?>
<div class="module-tete">
    <h1><?= e($chant['titre']) ?></h1>
    <span class="ton"><?= e($chant['tonalite_originale']) ?></span>
</div>

<div class="infos-chant">
    <div class="paroles">
        <?= nl2br(e($chant['paroles'])) ?>
    </div>

    <?php if ($chant['accords']): ?>
    <div class="accords">
        <h3>Accords</h3>
        <pre class="accords-text"><?= e($chant['accords']) ?></pre>
    </div>
    <?php endif; ?>

    <div class="tags">
        <?php foreach (explode(',', $chant['tags_noms']) as $tag): ?>
            <span class="badge"><?= e($tag) ?></span>
        <?php endforeach; ?>
    </div>
</div>

<div class="actions-chant">
    <a class="bouton-lien" href="?/louange/versions/<?= $chant['id'] ?>">Transposer</a>
    <a class="bouton-lien" href="?/louage/import/<?= $chant['id'] ?>">Import Setly</a>
</div>

<?php
    echo bas_haut();
    exit;
}

// Si on arrive ici, c'est qu'on a chanté trouvé
echo '<p>Chant non trouvé.</p>';
echo bas_haut();