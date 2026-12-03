<?php
// Brique Modules : liste et création.
// Variables : $module (Administration), $modules, $erreurs, $saisie, $admin (peut modifier)
?>
<section class="carte">
  <h2>Modules</h2>
  <?php if (!$modules): ?>
    <p class="discret">Aucun module pour l'instant.</p>
  <?php else: ?>
    <ul class="liste">
      <?php foreach ($modules as $rang => $m): ?>
        <li>
          <?php if ($admin): ?>
            <?php /* La place dans le menu se règle avec les flèches */ ?>
            <?php afficher('fleches-formulaire', ['champ' => 'module_id', 'id' => $m['id'],
                'premier' => $rang === 0, 'dernier' => $rang === count($modules) - 1]); ?>
          <?php endif; ?>
          <span class="ligne-module">
            <a href="<?= e(url_module($module['slug'], 'modules', 'modifier') . '?id=' . (int) $m['id']) ?>"><?= e($m['nom']) ?></a>
            <span class="discret">· <?= e(MODULES_TYPES[$m['type']]) ?> · <?= (int) $m['nb_membres'] ?> membre(s)</span><br>
            <span class="discret">
              <?= $m['briques'] ? 'Briques : ' . e(implode(', ', $m['briques'])) : 'Aucune brique' ?>
              <?php if ($m['type'] === 'service'): ?>
                · <?= $m['responsables']
                    ? 'Responsable(s) : ' . e(implode(', ', array_map(fn($r) => $r['prenom'] . ' ' . $r['nom'], $m['responsables'])))
                    : 'Pas de responsable' ?>
              <?php endif; ?>
            </span>
          </span>
          <span class="actions-ligne">
            <?php /* Décision du plan : l'admin atteint les modules dont il ne fait pas partie depuis ici */ ?>
            <?php if ($admin): ?>
              <a class="bouton bouton-petit" href="<?= e(url_module($m['slug'])) ?>">Ouvrir</a>
            <?php endif; ?>
            <?php if ($admin): ?>
              <details class="menu-points">
                <summary aria-label="Actions sur « <?= e($m['nom']) ?> »">⋮</summary>
                <div class="menu-deroulant">
                  <a class="entree" href="<?= e(url_module($module['slug'], 'modules', 'modifier') . '?id=' . (int) $m['id']) ?>">Modifier le module</a>
                </div>
              </details>
            <?php else: ?>
              <a class="bouton bouton-petit bouton-secondaire" href="<?= e(url_module($module['slug'], 'modules', 'modifier') . '?id=' . (int) $m['id']) ?>">Voir</a>
            <?php endif; ?>
          </span>
        </li>
      <?php endforeach; ?>
    </ul>
  <?php endif; ?>
</section>

<?php if ($admin): ?>
<section class="carte">
  <h2>Créer un module</h2>
  <form method="post" class="formulaire" novalidate>
    <?= champ_csrf() ?>
    <input type="hidden" name="action" value="creer">
    <div class="champ<?= isset($erreurs['nom']) ? ' en-erreur' : '' ?>">
      <label for="nom">Nom</label>
      <input id="nom" name="nom" value="<?= e($saisie['nom']) ?>" maxlength="100" placeholder="Ex : Accueil, Jeunes…">
      <?php if (isset($erreurs['nom'])): ?><p class="erreur-champ"><?= e($erreurs['nom']) ?></p><?php endif; ?>
    </div>
    <fieldset class="champ">
      <legend>Type</legend>
      <label class="case"><input type="radio" name="type" value="service" <?= $saisie['type'] === 'service' ? 'checked' : '' ?>>
        Service <span class="discret">— on y entre avec l'accord d'un responsable</span></label>
      <label class="case"><input type="radio" name="type" value="groupe" <?= $saisie['type'] === 'groupe' ? 'checked' : '' ?>>
        Groupe <span class="discret">— on y entre librement, pas de responsable</span></label>
      <?php if (isset($erreurs['type'])): ?><p class="erreur-champ"><?= e($erreurs['type']) ?></p><?php endif; ?>
    </fieldset>
    <p class="aide">L'adresse du module (ex. /m/accueil) est fabriquée à partir du nom et ne changera plus ensuite.</p>
    <button class="bouton">Créer le module</button>
  </form>
</section>
<?php endif; ?>
