<?php
// Les rubriques de la brique Enfants. « Groupes » seulement pour ceux qui gèrent.
// Variables : $module, $actif ('enfants', 'appel', 'anniversaires' ou 'groupes'), $gestion
$rubriques = ['enfants' => ['', 'Enfants'], 'appel' => ['appel', 'Appel'], 'anniversaires' => ['anniversaires', 'Anniversaires']];
if ($gestion) {
    $rubriques['groupes'] = ['groupes', 'Groupes'];
}
?>
<nav class="sous-onglets" aria-label="Rubriques">
  <?php foreach ($rubriques as $cle => [$page, $titre]): ?>
    <a href="<?= e(url_module($module['slug'], 'enfants', $page)) ?>"<?= $actif === $cle ? ' class="actif" aria-current="page"' : '' ?>><?= e($titre) ?></a>
  <?php endforeach; ?>
</nav>
