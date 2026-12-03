<?php
// Les deux rubriques de la brique : Tous les comptes (page principale) et Demandes.
// Le nombre de demandes en attente est affiché, pour qu'elles ne passent pas inaperçues.
// Variables : $module, $actif ('comptes' ou 'demandes'), $nb_demandes
?>
<nav class="sous-onglets" aria-label="Rubriques">
  <a href="<?= e(url_module($module['slug'], 'comptes')) ?>"<?= $actif === 'comptes' ? ' class="actif" aria-current="page"' : '' ?>>Tous les comptes</a>
  <a href="<?= e(url_module($module['slug'], 'comptes', 'demandes')) ?>"<?= $actif === 'demandes' ? ' class="actif" aria-current="page"' : '' ?>>Demandes<?= $nb_demandes > 0 ? ' (' . (int) $nb_demandes . ')' : '' ?></a>
</nav>
