<?php
// Migrations de la base.
// Variables : $migrations (chacune : nom, fichier, passee_le ou null), $en_attente (nombre)
?>
<section class="carte">
  <h2>À passer</h2>
  <?php if ($en_attente === 0): ?>
    <p class="discret">La base est à jour : toutes les migrations sont passées.</p>
  <?php else: ?>
    <p><?= $en_attente ?> migration(s) en attente. Elles passeront dans l'ordre de la liste ci-dessous.</p>
    <p class="aide">Sauvegarde la base avant de lancer (phpMyAdmin → Exporter).</p>
    <form method="post" onsubmit="return confirm('La base est-elle sauvegardée ?');">
      <?= champ_csrf() ?>
      <input type="hidden" name="action" value="lancer">
      <button class="bouton">Lancer les migrations</button>
    </form>
  <?php endif; ?>
</section>

<section class="carte">
  <h2>Toutes les migrations</h2>
  <ul class="liste">
    <?php foreach ($migrations as $migration): ?>
      <li>
        <span><?= e($migration['nom']) ?></span>
        <?php if ($migration['passee_le'] !== null): ?>
          <span class="discret">passée le <?= e(date('d/m/Y', strtotime($migration['passee_le']))) ?></span>
        <?php else: ?>
          <span class="badge badge-attente">À passer</span>
        <?php endif; ?>
      </li>
    <?php endforeach; ?>
  </ul>
</section>
