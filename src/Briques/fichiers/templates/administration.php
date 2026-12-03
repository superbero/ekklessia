<?php
// Fichiers dans Administration : à vérifier (admins), dossier de l'Administration, réglages (admins).
// Variables : $module, $vue, $admin, $nb_verifier, $a_verifier, $seuil_mo, $vue_dossier
?>
<nav class="sous-onglets" aria-label="Rubriques">
  <?php if ($admin): ?>
    <a href="<?= e(url_module($module['slug'], 'fichiers')) ?>?vue=verifier"<?= $vue === 'verifier' ? ' class="actif" aria-current="page"' : '' ?>>À vérifier<?= $nb_verifier > 0 ? ' (' . $nb_verifier . ')' : '' ?></a>
  <?php endif; ?>
  <a href="<?= e(url_module($module['slug'], 'fichiers')) ?>?vue=dossier"<?= $vue === 'dossier' ? ' class="actif" aria-current="page"' : '' ?>>Dossier Administration</a>
  <?php if ($admin): ?>
    <a href="<?= e(url_module($module['slug'], 'fichiers')) ?>?vue=reglages"<?= $vue === 'reglages' ? ' class="actif" aria-current="page"' : '' ?>>Réglages</a>
  <?php endif; ?>
</nav>

<?php if ($vue === 'verifier'): ?>
  <section class="carte">
    <h2>Fichiers à vérifier</h2>
    <?php if (!$a_verifier): ?>
      <p class="discret">Rien à vérifier.</p>
    <?php else: ?>
      <p class="aide">Les fichiers de plus de <?= (int) $seuil_mo ?> Mo déposés par les membres attendent ici ton accord. Ils restent invisibles pour les autres jusque-là.</p>
      <ul class="liste">
        <?php foreach ($a_verifier as $f): ?>
          <li>
            <span class="element-fichier">
              <a href="/fichiers/ouvrir?id=<?= (int) $f['id'] ?>" target="_blank" rel="noopener"><?= e($f['nom']) ?></a>
              <span class="discret">
                <?= e(fichiers_taille_lisible((int) $f['taille'])) ?>
                · <?= e($f['deposant'] ?? 'compte supprimé') ?> · <?= e(date('d/m/Y', strtotime($f['depose_le']))) ?>
                · dans <?= e($f['module_nom'] ?? 'Église de Réveil') ?><?= $f['dossier_nom'] ? ' › ' . e($f['dossier_nom']) : '' ?>
              </span>
              
            </span>
            <span class="actions-ligne">
              <form method="post">
                <?= champ_csrf() ?>
                <input type="hidden" name="action" value="approuver">
                <input type="hidden" name="cible" value="<?= (int) $f['id'] ?>">
                <button class="bouton bouton-petit">Approuver</button>
              </form>
              <form method="post" onsubmit="return confirm(<?= e(json_encode('Supprimer « ' . $f['nom'] . ' » ?')) ?>);">
                <?= champ_csrf() ?>
                <input type="hidden" name="action" value="supprimer_verifier">
                <input type="hidden" name="cible" value="<?= (int) $f['id'] ?>">
                <button class="bouton bouton-petit bouton-secondaire">Supprimer</button>
              </form>
            </span>
          </li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
  </section>

<?php elseif ($vue === 'reglages'): ?>
  <section class="carte">
    <h2>Réglages</h2>
    <form method="post" class="renommer-role">
      <?= champ_csrf() ?>
      <input type="hidden" name="action" value="seuil">
      <label for="seuil">Au-delà de</label>
      <input type="number" id="seuil" name="seuil" value="<?= (int) $seuil_mo ?>" min="1" class="champ-court">
      <span>Mo, un fichier déposé attend l'accord d'un admin.</span>
      <button class="bouton bouton-petit">Enregistrer</button>
    </form>
  </section>

<?php else: ?>
  <?php afficher_brique('dossier', $vue_dossier); ?>
<?php endif; ?>
