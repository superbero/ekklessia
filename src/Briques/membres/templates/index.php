<?php
// Brique Membres : la liste, et la gestion pour ceux qui gèrent le module.
// Variables : $module, $membres (chacun : id, prenom, nom, role, etiquettes),
//             $gestion (peut gérer), $admin, $demandes
?>
<?php if ($demandes): ?>
  <section class="carte">
    <h2>Demandes pour rejoindre <?= e($module['nom']) ?></h2>
    <ul class="liste">
      <?php foreach ($demandes as $d): ?>
        <?php $nom_complet = $d['prenom'] . ' ' . $d['nom']; ?>
        <li>
          <span>
            <strong><?= e($nom_complet) ?></strong><br>
            <span class="discret">demande du <?= e(date('d/m/Y', strtotime($d['demande_le']))) ?></span>
          </span>
          <?php if ($d['statut_compte'] !== 'actif' && !$admin): ?>
            <span class="aide">Tu pourras décider une fois son compte validé par un admin.</span>
          <?php else: ?>
            <span class="actions-ligne">
              <form method="post">
                <?= champ_csrf() ?>
                <input type="hidden" name="action" value="accepter_demande">
                <input type="hidden" name="membre_id" value="<?= (int) $d['id'] ?>">
                <button class="bouton bouton-petit">Accepter</button>
              </form>
              <form method="post" onsubmit="return confirm(<?= e(json_encode('Refuser la demande de ' . $nom_complet . ' ?')) ?>);">
                <?= champ_csrf() ?>
                <input type="hidden" name="action" value="refuser_demande">
                <input type="hidden" name="membre_id" value="<?= (int) $d['id'] ?>">
                <button class="bouton bouton-petit bouton-secondaire">Refuser</button>
              </form>
            </span>
          <?php endif; ?>
        </li>
      <?php endforeach; ?>
    </ul>
  </section>
<?php endif; ?>

<section class="carte">
  <h2>Membres (<?= count($membres) ?>)</h2>
  <?php if (!$membres): ?>
    <p class="discret">Personne ne fait encore partie de ce module.</p>
  <?php else: ?>
    <ul class="liste">
      <?php foreach ($membres as $personne): ?>
        <?php $nom_complet = $personne['prenom'] . ' ' . $personne['nom']; ?>
        <li class="ligne-membre">
          <span>
            <strong><?= e($nom_complet) ?></strong>
            <?php if ($personne['role'] === 'responsable'): ?><span class="badge">Responsable</span><?php endif; ?>
            <?php foreach ($personne['etiquettes'] as $etiquette): ?>
              <span class="badge badge-role"><?= e($etiquette) ?></span>
            <?php endforeach; ?>
          </span>

          <?php if ($gestion && $personne['role'] !== 'responsable'): ?>
            <form method="post" onsubmit="return confirm(<?= e(json_encode('Retirer ' . $nom_complet . ' de « ' . $module['nom'] . ' » ? Ses services à venir dans ce module seront libérés. Cette personne pourra redemander à le rejoindre.')) ?>);">
              <?= champ_csrf() ?>
              <input type="hidden" name="action" value="retirer">
              <input type="hidden" name="membre_id" value="<?= (int) $personne['id'] ?>">
              <button class="bouton bouton-petit bouton-secondaire">Retirer</button>
            </form>
          <?php endif; ?>
        </li>
      <?php endforeach; ?>
    </ul>
  <?php endif; ?>
</section>
