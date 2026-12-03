<?php
// Les modèles du module : un bloc par modèle, avec « Remplir » et le menu ⋮.
// Variables : $module, $modeles

$adresse = fn(string $page, array $m) => url_module($module['slug'], 'documents-types', $page) . '?id=' . (int) $m['id'];
?>
<p class="barre-actions"><a class="bouton" href="<?= e(url_module($module['slug'], 'documents-types', 'modele')) ?>">+ Nouveau modèle</a></p>

<?php if (!$modeles): ?>
  <section class="carte"><p class="discret">Aucun modèle pour l'instant. Crée le premier avec « + Nouveau modèle ».</p></section>
<?php endif; ?>

<?php foreach ($modeles as $m): ?>
  <section class="carte carte-modele">
    <div class="tete-projet">
      <h2><?= e($m['titre']) ?></h2>
      <details class="menu-points">
        <summary aria-label="Actions sur « <?= e($m['titre']) ?> »">⋮</summary>
        <div class="menu-deroulant">
          <a class="entree" href="<?= e($adresse('modele', $m)) ?>">Modifier</a>
          <form method="post" onsubmit="return confirm(<?= e(json_encode('Supprimer le modèle « ' . $m['titre'] . ' » ?')) ?>);">
            <?= champ_csrf() ?>
            <input type="hidden" name="action" value="supprimer">
            <input type="hidden" name="modele_id" value="<?= (int) $m['id'] ?>">
            <button class="entree-danger">Supprimer</button>
          </form>
        </div>
      </details>
    </div>
    <?php /* Le début du texte, sans les marques de mise en forme */ ?>
    <p class="apercu-modele"><?= e(mb_strimwidth(str_replace('**', '', preg_replace('/\s+/', ' ', $m['texte'])), 0, 180, '…')) ?></p>
    <a class="bouton bouton-petit" href="<?= e($adresse('remplir', $m)) ?>">Remplir</a>
  </section>
<?php endforeach; ?>
