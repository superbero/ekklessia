<?php
// Bloc « Prochains événements » du Tableau de bord (prise « tableau_de_bord »).
// Variables : $evenements
?>
<ul class="liste">
  <?php foreach ($evenements as $ev): ?>
    <?php $jour = date_longue($ev['date_debut']); ?>
    <li>
      <span>
        <strong><?= e(mb_strtoupper(mb_substr($jour, 0, 1)) . mb_substr($jour, 1)) ?></strong>
        <?php if ($ev['heure_debut']): ?><span class="discret">· <?= e(heure_courte($ev['heure_debut'])) ?></span><?php endif; ?>
        — <?= e($ev['titre']) ?>
      </span>
    </li>
  <?php endforeach; ?>
</ul>
<p class="lien-indisponibilites"><a href="/calendrier">Voir le calendrier →</a></p>
