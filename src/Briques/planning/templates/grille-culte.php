<?php
// Le planning d'un service pour un culte : chaque poste avec qui y est,
// « à pourvoir », « pas besoin » ou « X a refusé ».
// Partagé par le planning du module et la vue d'ensemble d'Administration,
// pour que les deux montrent exactement la même chose (leçon n°7).
// Variables : $postes, $cases (poste_id => affectes/inutile/refus), $culte,
//             $module (le service : pour le bouton Refuser), $moi (id de la personne connectée)
?>
<ul class="liste liste-postes">
  <?php foreach ($postes as $poste): ?>
    <?php $case = $cases[(int) $poste['id']]; ?>
    <li>
      <span class="nom-poste"><?= e($poste['nom']) ?></span>
      <span class="qui">
        <?php if ($case['inutile']): ?>
          <span class="discret">pas besoin</span>
        <?php elseif ($case['affectes']): ?>
          <?= e(implode(', ', array_map(fn($p) => $p['prenom'] . ' ' . $p['nom'], $case['affectes']))) ?>
          <?php if (in_array($moi, array_column($case['affectes'], 'id'), true)): ?>
            <?= rendre_template_brique('planning', 'bouton-refuser', ['culte' => $culte, 'poste' => $poste, 'module' => $module]) ?>
          <?php endif; ?>
        <?php else: ?>
          <span class="texte-attente">à pourvoir</span>
        <?php endif; ?>
        <?php foreach ($case['refus'] as $nom): ?>
          <br><span class="refus"><?= e($nom) ?> a refusé</span>
        <?php endforeach; ?>
      </span>
    </li>
  <?php endforeach; ?>
</ul>
