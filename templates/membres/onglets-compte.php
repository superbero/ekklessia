<?php
// Onglets de Mon compte, partagés par ses pages (leçon n°7).
// La liste vient de onglets_compte() : les briques peuvent y ajouter les leurs.
// Variable : $membre
?>
<nav class="onglets" aria-label="Rubriques de Mon compte">
  <?php foreach (onglets_compte($membre) as $onglet): ?>
    <a href="<?= e($onglet['url']) ?>"<?= $onglet['actif'] ? ' class="actif" aria-current="page"' : '' ?>><?= e($onglet['titre']) ?></a>
  <?php endforeach; ?>
</nav>
