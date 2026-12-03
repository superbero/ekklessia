<?php
// Projets d'un module : un bloc par projet, les uns sous les autres
// (titre, notes, to-do), puis les projets archivés pour ceux qui gèrent.
// Variables : $module, $projets, $archives, $membres, $gestion, $lien_responsable

/** Le bloc d'un projet. $archive : rangé dans les archives (on peut le remettre). */
$bloc = function (array $p, bool $archive) use ($membres, $gestion): void {
    $id = (int) $p['id'];
    ?>
    <section class="carte carte-projet<?= $archive ? ' projet-archive' : '' ?>" id="projet-<?= $id ?>">
      <div class="tete-projet">
        <h2><?= e($p['titre']) ?></h2>
        <?php /* Le petit menu ⋮ : Renommer, Archiver (responsables et admins), Supprimer */ ?>
        <details class="menu-points">
          <summary aria-label="Actions sur « <?= e($p['titre']) ?> »">⋮</summary>
          <div class="menu-deroulant">
            <details>
              <summary>Renommer</summary>
              <form method="post">
                <?= champ_csrf() ?>
                <input type="hidden" name="action" value="renommer_projet">
                <input type="hidden" name="projet_id" value="<?= $id ?>">
                <input name="titre" value="<?= e($p['titre']) ?>" maxlength="<?= PROJETS_LONGUEUR_TITRE ?>" required aria-label="Nouveau nom">
                <button class="bouton bouton-petit">Renommer</button>
              </form>
            </details>
            <?php if ($gestion): ?>
              <form method="post">
                <?= champ_csrf() ?>
                <input type="hidden" name="action" value="<?= $archive ? 'desarchiver' : 'archiver' ?>">
                <input type="hidden" name="projet_id" value="<?= $id ?>">
                <button class="entree"><?= $archive ? 'Remettre en cours' : 'Archiver' ?></button>
              </form>
            <?php endif; ?>
            <form method="post" onsubmit="return confirm(<?= e(json_encode('Supprimer le projet « ' . $p['titre'] . ' », ses notes et toutes ses tâches ?')) ?>);">
              <?= champ_csrf() ?>
              <input type="hidden" name="action" value="supprimer_projet">
              <input type="hidden" name="projet_id" value="<?= $id ?>">
              <button class="entree-danger">Supprimer</button>
            </form>
          </div>
        </details>
      </div>

      <div class="notes-projet">
        <?php if ($p['notes'] !== ''): ?>
          <p><?= nl2br(e($p['notes'])) ?></p>
        <?php endif; ?>
        <details class="modifier-notes">
          <summary class="bouton-lien"><?= $p['notes'] === '' ? 'Ajouter des notes' : 'Modifier les notes' ?></summary>
          <form method="post" class="formulaire">
            <?= champ_csrf() ?>
            <input type="hidden" name="action" value="modifier_projet">
            <input type="hidden" name="projet_id" value="<?= $id ?>">
            <?php /* Le nom se change dans le menu ⋮ : ici, il repart tel quel */ ?>
            <input type="hidden" name="titre" value="<?= e($p['titre']) ?>">
            <div class="champ">
              <label for="notes-<?= $id ?>">Notes</label>
              <textarea id="notes-<?= $id ?>" name="notes" rows="6" maxlength="<?= PROJETS_LONGUEUR_NOTES ?>"><?= e($p['notes']) ?></textarea>
            </div>
            <div><button class="bouton bouton-petit">Enregistrer</button></div>
          </form>
        </details>
      </div>

      <h3 class="sous-titre-carte">To-do</h3>
      <?php afficher_brique('taches', ['taches' => $p['taches'], 'membres' => $membres, 'changer_etat' => true, 'modifier' => true]); ?>

      <form method="post" class="ajout-tache">
        <?= champ_csrf() ?>
        <input type="hidden" name="action" value="ajouter_tache">
        <input type="hidden" name="projet_id" value="<?= $id ?>">
        <input type="date" name="echeance" aria-label="Pour le (facultatif)" title="Pour le (facultatif)">
        <input name="texte" placeholder="Nouvelle tâche" maxlength="<?= PROJETS_LONGUEUR_TACHE ?>" required aria-label="Nouvelle tâche">
        <?php afficher_brique('choix-qui', ['membres' => $membres, 'choisi' => 0]); ?>
        <button class="bouton bouton-petit">Ajouter</button>
      </form>
    </section>
    <?php
};
?>
<details class="nouveau-projet"<?= !$projets ? ' open' : '' ?>>
  <summary class="bouton">+ Nouveau projet</summary>
  <form method="post" class="carte formulaire formulaire-ligne">
    <?= champ_csrf() ?>
    <input type="hidden" name="action" value="creer_projet">
    <div class="champ">
      <label for="nouveau-titre">Nom du projet</label>
      <input id="nouveau-titre" name="titre" maxlength="<?= PROJETS_LONGUEUR_TITRE ?>" placeholder="Ex. Spectacle de Noël" required>
    </div>
    <button class="bouton">Créer</button>
  </form>
</details>

<?php if (!$projets): ?>
  <section class="carte"><p class="discret">Aucun projet en cours. Crée le premier avec « + Nouveau projet ».</p></section>
<?php endif; ?>

<?php foreach ($projets as $p) { $bloc($p, false); } ?>

<?php if ($gestion && $archives): ?>
  <h2 class="titre-archives" id="archives">Projets archivés</h2>
  <p class="aide">Visibles seulement par les responsables du module et les admins.</p>
  <?php foreach ($archives as $p): ?>
    <details class="carte archive-repliee">
      <summary><strong><?= e($p['titre']) ?></strong> <span class="discret">· archivé le <?= e(date('d/m/Y', strtotime($p['archive_le']))) ?></span></summary>
      <?php $bloc($p, true); ?>
    </details>
  <?php endforeach; ?>
<?php endif; ?>

<?php if ($lien_responsable !== null): ?>
  <p class="lien-responsable"><a href="<?= e($lien_responsable) ?>">Voir les tâches du responsable <?= e($module['nom']) ?> →</a></p>
<?php endif; ?>
