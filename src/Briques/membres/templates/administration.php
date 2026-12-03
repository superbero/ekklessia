<?php
// Brique Membres dans le module Administration : les admins et les responsables.
// Personne n'y est inscrit, la liste est calculée ; on gère ces droits
// dans les onglets Tous les comptes et Modules.
// Variables : $personnes (id, prenom, nom, est_admin, services)
?>
<section class="carte">
  <h2>Admins et responsables (<?= count($personnes) ?>)</h2>
  <p class="aide">Ce sont les personnes qui ont accès à Administration. Les droits se changent dans les onglets Tous les comptes et Modules.</p>
  <ul class="liste">
    <?php foreach ($personnes as $personne): ?>
      <li>
        <span>
          <strong><?= e($personne['prenom'] . ' ' . $personne['nom']) ?></strong>
          <?php if ($personne['est_admin']): ?><span class="badge">Admin</span><?php endif; ?>
          <?php foreach ($personne['services'] as $service): ?>
            <span class="badge badge-role">Responsable <?= e($service) ?></span>
          <?php endforeach; ?>
        </span>
      </li>
    <?php endforeach; ?>
  </ul>
</section>
