<?php
// Bloc du Tableau de bord : les tâches pas encore faites que les admins
// ont données au responsable, service par service.
// Variables : $services, $taches ([service_id => tâches]), $administration
?>
<?php foreach ($services as $s): $id = (int) $s['id']; ?>
  <p class="sous-titre-carte"><?= e($s['nom']) ?></p>
  <ul class="liste liste-taches-accueil">
    <?php foreach ($taches[$id] as $t): ?>
      <li>
        <a href="<?= e(projets_adresse_service($administration, $id)) ?>"><?= e($t['texte']) ?></a>
        <span class="discret">
          <?php if ($t['echeance'] !== null): ?>
            <span class="<?= projets_en_retard($t) ? 'en-retard' : '' ?>">pour le <?= e(projets_date_courte($t['echeance'])) ?></span> ·
          <?php endif; ?>
          <?= e(PROJETS_ETATS[$t['etat']]) ?>
        </span>
      </li>
    <?php endforeach; ?>
  </ul>
<?php endforeach; ?>
