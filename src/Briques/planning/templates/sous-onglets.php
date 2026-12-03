<?php
// Les rubriques du Planning, pour ceux qui gèrent le module.
// Variables : $module, $actif ('planning', 'equipe' ou 'postes')
$rubriques = ['planning' => ['', 'Planning'], 'equipe' => ['equipe', 'Gestion d\'équipe'], 'postes' => ['postes', 'Postes']];
?>
<nav class="sous-onglets" aria-label="Rubriques">
  <?php foreach ($rubriques as $cle => [$page, $titre]): ?>
    <a href="<?= e(url_module($module['slug'], 'planning', $page)) ?>"<?= $actif === $cle ? ' class="actif" aria-current="page"' : '' ?>><?= e($titre) ?></a>
  <?php endforeach; ?>
</nav>
