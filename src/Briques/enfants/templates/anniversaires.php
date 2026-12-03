<?php
// Les anniversaires, un bloc par mois de janvier à décembre.
// Variables : $module, $anniversaires, $prochains (le ou les plus proches), $gestion

$mois = [1 => 'Janvier', 'Février', 'Mars', 'Avril', 'Mai', 'Juin', 'Juillet', 'Août', 'Septembre', 'Octobre', 'Novembre', 'Décembre'];
$par_mois = [];
foreach ($anniversaires as $a) {
    $par_mois[(int) date('n', strtotime($a['date_naissance']))][] = $a;
}
/** « aujourd'hui », « demain », « dans 12 jours » */
$quand = fn(int $jours) => match (true) { $jours === 0 => 'aujourd\'hui', $jours === 1 => 'demain', default => "dans $jours jours" };
?>
<?php afficher_brique('sous-onglets', ['module' => $module, 'actif' => 'anniversaires', 'gestion' => $gestion]); ?>

<?php if (!$anniversaires): ?>
  <section class="carte"><p class="discret">Aucun enfant inscrit pour l'instant.</p></section>
<?php else: ?>
  <section class="carte carte-aujourdhui">
    <h2>Prochain anniversaire</h2>
    <?php foreach ($prochains as $p): ?>
      <p class="prochain-anniversaire"><strong><?= e($p['prenom'] . ' ' . $p['nom']) ?></strong>
        aura <?= (int) $p['age_futur'] ?> ans <?= e($quand($p['dans'])) ?>,
        le <?= e(date_longue($p['prochain'])) ?><?= $p['groupe'] ? ' · ' . e($p['groupe']) : '' ?></p>
    <?php endforeach; ?>
  </section>

  <?php foreach ($par_mois as $numero => $enfants): ?>
    <section class="carte">
      <h2><?= e($mois[$numero]) ?></h2>
      <ul class="liste liste-anniversaires">
        <?php foreach ($enfants as $a): ?>
          <li<?= $a['dans'] <= 14 ? ' class="bientot"' : '' ?>>
            <span class="jour-anniversaire"><?= (int) date('j', strtotime($a['date_naissance'])) ?></span>
            <span class="fiche-enfant">
              <strong><?= e($a['prenom'] . ' ' . $a['nom']) ?></strong>
              <span class="discret">aura <?= (int) $a['age_futur'] ?> ans<?= $a['groupe'] ? ' · ' . e($a['groupe']) : '' ?></span>
            </span>
            <?php if ($a['dans'] <= 14): ?><span class="badge badge-attente"><?= e($quand($a['dans'])) ?></span><?php endif; ?>
          </li>
        <?php endforeach; ?>
      </ul>
    </section>
  <?php endforeach; ?>
<?php endif; ?>
