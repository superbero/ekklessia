<?php
// Mon compte › Mes indisponibilités.
// Variables : $membre, $jours (dates à venir), $conflits (date => services prévus ce jour-là),
//             $saisie (du, au), $erreur
afficher('membres/onglets-compte', ['membre' => $membre]);
?>

<?php if ($conflits): ?>
  <section class="carte carte-alerte" role="alert">
    <h2>Tu es programmé(e) un jour où tu es indisponible</h2>
    <p class="aide">Le responsable compte sur toi : refuse ces services pour qu'il puisse te remplacer.</p>
    <ul class="liste">
      <?php foreach ($conflits as $date => $services): ?>
        <?php foreach ($services as $s): ?>
          <li>
            <span><strong><?= e(date_longue($date)) ?></strong> — <?= e($s['module']) ?> : <?= e($s['poste']) ?></span>
            <?= rendre_template_brique('planning', 'bouton-refuser', [
                'culte'  => ['id' => $s['culte_id'], 'date_culte' => $s['date_culte'], 'titre' => $s['titre']],
                'poste'  => ['id' => $s['poste_id'], 'nom' => $s['poste']],
                'module' => ['nom' => $s['module'], 'slug' => $s['slug']],
                'retour' => '/mon-compte/indisponibilites',
            ]) ?>
          </li>
        <?php endforeach; ?>
      <?php endforeach; ?>
    </ul>
  </section>
<?php endif; ?>

<section class="carte">
  <h2>Je ne suis pas disponible</h2>
  <p class="aide">Par jours entiers, pour tous tes services d'un coup. Les responsables ne sont pas bloqués,
    mais ils voient un avertissement s'ils te programment ce jour-là.</p>
  <form method="post" class="formulaire" novalidate>
    <?= champ_csrf() ?>
    <input type="hidden" name="action" value="ajouter">
    <div class="deux-colonnes">
      <div class="champ<?= $erreur ? ' en-erreur' : '' ?>">
        <label for="du">Le (ou du)</label>
        <input type="date" id="du" name="du" value="<?= e($saisie['du']) ?>" min="<?= e(date('Y-m-d')) ?>" required>
      </div>
      <div class="champ">
        <label for="au">Au (facultatif)</label>
        <input type="date" id="au" name="au" value="<?= e($saisie['au']) ?>" min="<?= e(date('Y-m-d')) ?>">
      </div>
    </div>
    <?php if ($erreur): ?><p class="erreur-champ"><?= e($erreur) ?></p><?php endif; ?>
    <button class="bouton">Ajouter</button>
  </form>
</section>

<section class="carte">
  <h2>Mes jours indisponibles</h2>
  <?php if (!$jours): ?>
    <p class="discret">Aucun pour l'instant.</p>
  <?php else: ?>
    <ul class="liste">
      <?php foreach ($jours as $date): ?>
        <li>
          <span><?= e(date_longue($date, true)) ?></span>
          <form method="post">
            <?= champ_csrf() ?>
            <input type="hidden" name="action" value="supprimer">
            <input type="hidden" name="date" value="<?= e($date) ?>">
            <button class="bouton bouton-petit bouton-secondaire">Je suis disponible</button>
          </form>
        </li>
      <?php endforeach; ?>
    </ul>
  <?php endif; ?>
</section>
