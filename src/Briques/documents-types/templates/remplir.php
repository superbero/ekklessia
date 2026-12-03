<?php
// Remplir un modèle : les trous à taper (une fois pour tous) et les enfants à cocher.
// Variables : $module, $modele, $source (null sans brique Enfants), $a_taper, $auto
?>
<p class="fil-dossiers"><a href="<?= e(url_module($module['slug'], 'documents-types')) ?>">Autorisations</a> › <?= e($modele['titre']) ?></p>

<?php /* target=_blank : les pages à imprimer s'ouvrent dans un nouvel onglet, celle-ci reste ouverte */ ?>
<form method="post" action="<?= e(url_module($module['slug'], 'documents-types', 'imprimer')) ?>" target="_blank" class="formulaire">
  <?= champ_csrf() ?>
  <input type="hidden" name="modele_id" value="<?= (int) $modele['id'] ?>">

  <section class="carte formulaire">
    <h2>À compléter</h2>
    <?php if (!$a_taper): ?>
      <p class="discret">Rien à taper : tout se remplit tout seul.</p>
    <?php else: ?>
      <div class="champs-document">
        <?php foreach ($a_taper as $trou): ?>
          <div class="champ">
            <label for="champ-<?= e($trou) ?>"><?= e(documents_types_libelle($trou)) ?></label>
            <input type="<?= documents_types_sorte($trou) ?>" id="champ-<?= e($trou) ?>" name="champs[<?= e($trou) ?>]" maxlength="200">
          </div>
        <?php endforeach; ?>
      </div>
      <p class="aide">Un champ laissé vide devient une ligne de pointillés, à compléter au stylo.</p>
    <?php endif; ?>
  </section>

  <section class="carte formulaire">
    <h2>Pour quels enfants ?</h2>
    <?php if ($source === null || !$source['groupes']): ?>
      <p class="discret">Pas de liste d'enfants dans ce module : une seule page sera fabriquée, à compléter au stylo.</p>
    <?php else: ?>
      <?php if ($auto): ?>
        <p class="aide">Rempli tout seul pour chaque enfant : <?= e(implode(', ', array_map(fn($t) => '{' . $t . '}', $auto))) ?>.</p>
      <?php endif; ?>
      <?php foreach ($source['groupes'] as $groupe => $personnes): ?>
        <fieldset class="groupe-document">
          <legend><label class="case"><input type="checkbox" data-tout-cocher> <?= e($groupe) ?></label></legend>
          <div class="pilules">
            <?php foreach ($personnes as $id => $p): ?>
              <label class="pilule"><input type="checkbox" name="personnes[]" value="<?= (int) $id ?>"> <?= e($p['nom']) ?></label>
            <?php endforeach; ?>
          </div>
        </fieldset>
      <?php endforeach; ?>
      <p class="aide">Une page par enfant coché. Personne de coché : une seule page, à compléter au stylo.</p>
    <?php endif; ?>
  </section>

  <p class="boutons-article">
    <button class="bouton">Fabriquer les documents</button>
    <a class="bouton-lien" href="<?= e(url_module($module['slug'], 'documents-types', 'modele') . '?id=' . (int) $modele['id']) ?>">Modifier le modèle</a>
  </p>
</form>
