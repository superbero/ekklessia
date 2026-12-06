<?php
declare(strict_types=1);

// ============================================================
// Page Catalogue — Chants de la Louange
// Affiche la liste des chants avec filtres et tags.
// ============================================================

// Titre de la page
$titre_page = 'Chants';

// Récupération des paramètres de filtre
$filtre_tag = reglage('filtre_tag') ?? '';
$filtre_tonalite = reglage('filtre_tonalite') ?? '';

// Récupération des chants du module
$module = module_par_slug((string) reglage('service_louange', ''));
if ($module === null) {
    $chants = [];
} else {
    $req = base()->prepare('
        SELECT c.id, c.titre, c.tonalite_originale, c.statut, c.setly_chant_id,
               (SELECT GROUP_CONCAT(t.nom) FROM tags t JOIN chant_tags ct ON t.id = ct.tag_id WHERE ct.chant_id = c.id) AS tags_noms
        FROM chants c
        WHERE c.module_id = ?
        ORDER BY c.titre
    ');
    $req->execute([$module['id']]);
    $chants = $req->fetchAll();
}

// Récupération des tags existants pour le filtre
$tags = [];
if (function_exists('tags')) {
    $req = base()->prepare('SELECT id, nom FROM tags ORDER BY nom');
    $req->execute();
    $tags = $req->fetchAll();
}
?>
<?php echo render_haut_titre($titre_page); ?>

<div class="module-tete">
    <h1>Chants</h1>
    <nav class="onglets">
        <a <?= !isset($filtre_tag) && !isset($filtre_tonalite) ? 'class="actif"' : '' ?> <?= $filtre_tag ? 'href="?tag=' . e($filtre_tag) . '"' : 'href="?"' ?>>Tous</a>
        <a <?= $filtre_tag ? 'class="actif"' : '' ?> <?= $filtre_tag ? 'href="?tag=' . e($filtre_tag) . '"' : 'href="?"' ?>>Tag : <?= e($filtre_tag) ?></a>
        <a <?= $filtre_tonalite ? 'class="actif"' : '' ?> <?= $filtre_tonalite ? 'href="?tonalite=' . e($filtre_tonalite) . '"' : 'href="?"' ?>>Tonalité : <?= e($filtre_tonalite) ?></a>
        <a class="bouton bouton-petit bouton-secondaire" href="<?= url_module('louange', 'import') ?>">Import Setly</a>
    </nav>
</div>

<div class="carte">
    <p class="aide"> <?= sizeof($chants) ?> chant(s) <?= sizeof($tags) ?> tag(s) disponibles ?></p>

    <ul class="liste liste-chants">
        <?php foreach ($chants as $chant) : ?>
            <li>
                <div class="infos-chant">
                    <a href="<?= url_module('louange', 'chant', $chant['id']) ?>><?= $chant['titre'] ?></a>
                    <span class="discret">· <?= $chant['tonalite_originale'] ?></span>
                    <div class="tags">
                        <?php foreach (explode(',', $chant['tags_noms']) as $tag) : ?>
                            <span class="badge"><?= $tag ?></span>
                        <?php endforeach; ?>
                    </div>
                </div>
                <div class="actions-chant">
                    <span class="ton"><?= $chant['tonalite_originale'] ?></span>
                    <a class="bouton-lien">Partition</a>
                    <a class="bouton-lien">Transposer</a>
                    <a class="bouton-lien">▶ Audio</a>
                </div>
            </li>
        <?php endforeach; ?>
        <?php if (empty($chants)) : ?>
            <li>Aucun chant affiché. <?= $filtre_tag ? 'Essayez avec un tag.' : '' ?><?= $filtre_tonalite ? ' ou une tonalité.' : '' ?></li>
        <?php endif; ?>
    </ul>
</div>

<?php echo bas_haut(); ?>