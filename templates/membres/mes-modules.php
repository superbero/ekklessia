<?php
// Mon compte → Mes modules.
// Variables : $membres_de, $demandes (en attente ou refusées), $rejoignables

afficher('membres/onglets-compte', ['membre' => membre_connecte()]);
?>

<section class="carte">
  <h2>Mes modules</h2>
  <?php if ($membres_de): ?>
    <ul class="liste">
      <?php foreach ($membres_de as $ligne): ?>
        <li>
          <span>
            <a href="<?= e(url_module($ligne['slug'])) ?>"><?= e($ligne['nom']) ?></a>
            <?php if ($ligne['role'] === 'responsable'): ?><span class="badge">Responsable</span><?php endif; ?>
          </span>
          <?php if ($ligne['role'] !== 'responsable'): ?>
            <form method="post" onsubmit="return confirm(<?= e(json_encode('Quitter « ' . $ligne['nom'] . ' » ? Tes rôles dans ce module seront effacés. Tu pourras redemander à le rejoindre plus tard.')) ?>);">
              <?= champ_csrf() ?>
              <input type="hidden" name="action" value="quitter">
              <input type="hidden" name="module_id" value="<?= (int) $ligne['module_id'] ?>">
              <button class="bouton bouton-petit bouton-secondaire">Quitter</button>
            </form>
          <?php endif; ?>
        </li>
      <?php endforeach; ?>
    </ul>
  <?php else: ?>
    <p class="discret">Tu ne fais encore partie d'aucun module.</p>
  <?php endif; ?>
</section>

<?php if ($demandes): ?>
  <section class="carte">
    <h2>Mes demandes</h2>
    <ul class="liste">
      <?php foreach ($demandes as $ligne): ?>
        <li>
          <span><?= e($ligne['nom']) ?></span>
          <?php if ($ligne['statut'] === 'refuse'): ?>
            <span class="badge badge-refuse">Refusée</span>
          <?php else: ?>
            <span class="badge badge-attente">En attente</span>
          <?php endif; ?>
        </li>
      <?php endforeach; ?>
    </ul>
  </section>
<?php endif; ?>

<section class="carte">
  <h2>Rejoindre un module</h2>
  <?php if ($rejoignables): ?>
    <p class="discret">Un groupe se rejoint directement. Pour un service, le responsable doit accepter ta demande.</p>
    <ul class="liste">
      <?php foreach ($rejoignables as $module): ?>
        <li>
          <span><?= e($module['nom']) ?> <span class="discret">· <?= $module['type'] === 'groupe' ? 'groupe' : 'service' ?></span></span>
          <form method="post">
            <?= champ_csrf() ?>
            <input type="hidden" name="action" value="rejoindre">
            <input type="hidden" name="module_id" value="<?= (int) $module['id'] ?>">
            <button class="bouton bouton-petit"><?= $module['type'] === 'groupe' ? 'Rejoindre' : 'Demander' ?></button>
          </form>
        </li>
      <?php endforeach; ?>
    </ul>
  <?php else: ?>
    <p class="discret">Tu fais déjà partie de tous les modules, ou tes demandes sont en cours.</p>
  <?php endif; ?>
</section>
