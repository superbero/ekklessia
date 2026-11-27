<?php
// Contenu du tableau de bord (le layout est ajouté autour par afficher_page).
// Variables : $membre, $mes_modules, $blocs (venus des briques : titre + contenu HTML)
?>
<p class="sous-titre">Bonjour <?= e($membre['prenom']) ?>.</p>

<section class="carte">
  <h2>Mes modules</h2>
  <?php if ($mes_modules): ?>
    <div class="grille-raccourcis">
      <?php foreach ($mes_modules as $module): ?>
        <a class="raccourci" href="<?= e(url_module($module['slug'])) ?>">
          <?= icone($module['type'] === 'groupe' ? 'groupe' : 'module') ?>
          <span><?= e($module['nom']) ?></span>
        </a>
      <?php endforeach; ?>
    </div>
  <?php else: ?>
    <p class="discret">Tu ne fais encore partie d'aucun module.</p>
  <?php endif; ?>
</section>

<?php foreach ($blocs as $bloc): ?>
  <section class="carte">
    <h2><?= e($bloc['titre']) ?></h2>
    <?= $bloc['contenu'] /* déjà échappé par le template de la brique */ ?>
  </section>
<?php endforeach; ?>
