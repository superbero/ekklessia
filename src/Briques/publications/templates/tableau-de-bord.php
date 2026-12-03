<?php
// Bloc du Tableau de bord : les articles qui attendent le responsable.
// Variables : $lignes (['module' => …, 'nombre' => n])
?>
<?php foreach ($lignes as $ligne): ?>
  <p><a href="<?= e(url_module($ligne['module']['slug'], 'publications')) ?>">
    <?= (int) $ligne['nombre'] ?> article<?= $ligne['nombre'] > 1 ? 's' : '' ?> à relire dans <?= e($ligne['module']['nom']) ?>
  </a></p>
<?php endforeach; ?>
