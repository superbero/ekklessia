<?php
// Flèches ▲▼ qui enregistrent tout de suite le nouvel ordre (un clic = un
// formulaire envoyé avec action=deplacer). La flèche du haut est grisée sur
// la première ligne, celle du bas sur la dernière, comme dans Setly.
// Variables : $champ (nom du champ de l'id, ex. 'module_id'), $id, $premier, $dernier
?>
<span class="fleches">
  <?php foreach (['monter' => '▲', 'descendre' => '▼'] as $sens => $dessin): ?>
    <form method="post">
      <?= champ_csrf() ?>
      <input type="hidden" name="action" value="deplacer">
      <input type="hidden" name="<?= e($champ) ?>" value="<?= (int) $id ?>">
      <input type="hidden" name="sens" value="<?= $sens ?>">
      <button class="fleche" aria-label="<?= $sens === 'monter' ? 'Monter' : 'Descendre' ?>"
              <?= ($sens === 'monter' && $premier) || ($sens === 'descendre' && $dernier) ? 'disabled' : '' ?>><?= $dessin ?></button>
    </form>
  <?php endforeach; ?>
</span>
