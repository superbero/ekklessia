<?php
// La liste « Qui » d'une tâche : les membres du module, ou personne.
// Partagée par l'ajout et la modification d'une tâche.
// Variables : $membres, $choisi (id du membre, 0 = personne)
?>
<select name="qui" aria-label="Qui doit le faire">
  <option value="0">Qui ? (personne)</option>
  <?php foreach ($membres as $m): ?>
    <option value="<?= (int) $m['id'] ?>"<?= (int) $m['id'] === $choisi ? ' selected' : '' ?>><?= e($m['prenom'] . ' ' . $m['nom']) ?></option>
  <?php endforeach; ?>
</select>
