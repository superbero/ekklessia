<?php
// Tous les enfants, un bloc par groupe (« Sans groupe » à la fin).
// Variables : $module, $enfants (avec 'groupe'), $gestion

$par_groupe = [];
foreach ($enfants as $enfant) {
    $par_groupe[$enfant['groupe'] ?? 'Sans groupe'][] = $enfant;
}
/** Un parent : son nom et son numéro, qu'on touche pour appeler. */
$parent = fn(string $nom, string $tel) => e($nom) . ' · <a href="tel:' . e($tel) . '">' . e(afficher_telephone($tel)) . '</a>';
?>
<?php afficher_brique('sous-onglets', ['module' => $module, 'actif' => 'enfants', 'gestion' => $gestion]); ?>

<p class="barre-actions"><a class="bouton" href="<?= e(url_module($module['slug'], 'enfants', 'enfant')) ?>">+ Ajouter un enfant</a></p>

<?php if (!$enfants): ?>
  <section class="carte"><p class="discret">Aucun enfant inscrit pour l'instant.</p></section>
<?php endif; ?>

<?php foreach ($par_groupe as $nom_groupe => $liste): ?>
  <section class="carte">
    <h2><?= e($nom_groupe) ?> <span class="discret">(<?= count($liste) ?>)</span></h2>
    <ul class="liste liste-enfants">
      <?php foreach ($liste as $enfant): ?>
        <li>
          <div class="fiche-enfant">
            <strong><?= e($enfant['prenom'] . ' ' . $enfant['nom']) ?></strong>
            <span class="discret"><?= enfants_age($enfant['date_naissance']) ?> ans</span>
            <?php if ($enfant['a_savoir'] !== ''): ?>
              <p class="a-savoir"><?= e($enfant['a_savoir']) ?></p>
            <?php endif; ?>
            <p class="parents">
              <?= $parent($enfant['parent1_nom'], $enfant['parent1_telephone']) ?>
              <?php if ($enfant['parent2_nom'] !== null): ?><br><?= $parent($enfant['parent2_nom'], $enfant['parent2_telephone']) ?><?php endif; ?>
            </p>
          </div>
          <?php if ($gestion): ?>
            <a class="bouton-lien" href="<?= e(url_module($module['slug'], 'enfants', 'enfant') . '?id=' . (int) $enfant['id']) ?>">Modifier</a>
          <?php endif; ?>
        </li>
      <?php endforeach; ?>
    </ul>
  </section>
<?php endforeach; ?>
