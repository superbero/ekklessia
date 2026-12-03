<?php
// Brique Modules : gérer un module (admin) ou le consulter (responsable).
// Un cadre pour le nom et les responsables, un cadre pour les briques.
// Variables : $module (Administration), $gere (le module géré), $liste (adresse de la liste),
//             $erreurs, $nom_saisi, $briques (cochables : code => fiche), $cochees (code => ordre),
//             $responsables, $possibles (membres du module qu'on peut nommer), $admin (peut modifier)

// Les briques dans l'ordre du module : les cochées d'abord, dans leur ordre, puis les autres
uksort($briques, fn($a, $b) => [!isset($cochees[$a]), $cochees[$a] ?? 0, $a] <=> [!isset($cochees[$b]), $cochees[$b] ?? 0, $b]);
?>
<p><a href="<?= e($liste) ?>">← Tous les modules</a></p>

<section class="carte">
  <?php if ($admin): ?>
    <form method="post" class="renommer-module" novalidate>
      <?= champ_csrf() ?>
      <input type="hidden" name="action" value="renommer">
      <input name="nom" value="<?= e($nom_saisi) ?>" maxlength="100" aria-label="Nom du module"<?= isset($erreurs['nom']) ? ' class="en-erreur-champ"' : '' ?>>
      <button class="bouton bouton-petit bouton-secondaire">Renommer</button>
    </form>
    <?php if (isset($erreurs['nom'])): ?><p class="erreur-champ"><?= e($erreurs['nom']) ?></p><?php endif; ?>
  <?php else: ?>
    <h2><?= e($gere['nom']) ?></h2>
  <?php endif; ?>

  <p class="sous-titre-carte">Responsables</p>
  <?php if ($gere['type'] !== 'service'): ?>
    <p class="discret">Un groupe n'a pas de responsable : ce sont les admins qui s'en occupent.</p>
  <?php else: ?>
    <ul class="liste">
      <?php foreach ($responsables as $r): ?>
        <li>
          <span><?= e($r['prenom'] . ' ' . $r['nom']) ?></span>
          <?php if ($admin): ?>
            <form method="post" onsubmit="return confirm(<?= e(json_encode('Retirer ' . $r['prenom'] . ' ' . $r['nom'] . ' des responsables ? Cette personne restera membre du module.')) ?>);">
              <?= champ_csrf() ?>
              <input type="hidden" name="action" value="retirer">
              <input type="hidden" name="membre_id" value="<?= (int) $r['id'] ?>">
              <button class="bouton-lien">Retirer</button>
            </form>
          <?php endif; ?>
        </li>
      <?php endforeach; ?>
      <?php if (!$responsables): ?>
        <li><span class="discret">Pas encore de responsable.</span></li>
      <?php endif; ?>
    </ul>

    <?php if ($admin): ?>
      <details class="ajouter-responsable">
        <summary>+ Ajouter un responsable</summary>
        <?php if (!$possibles): ?>
          <p class="discret">Personne d'autre dans ce module. Un responsable doit d'abord en être membre.</p>
        <?php else: ?>
          <ul class="liste">
            <?php foreach ($possibles as $p): ?>
              <li>
                <span><?= e($p['prenom'] . ' ' . $p['nom']) ?></span>
                <form method="post">
                  <?= champ_csrf() ?>
                  <input type="hidden" name="action" value="nommer">
                  <input type="hidden" name="membre_id" value="<?= (int) $p['id'] ?>">
                  <button class="bouton bouton-petit">Nommer</button>
                </form>
              </li>
            <?php endforeach; ?>
          </ul>
        <?php endif; ?>
      </details>
    <?php endif; ?>
  <?php endif; ?>
</section>

<section class="carte">
  <h2>Briques</h2>
  <?php if (!$admin): ?>
    <?php asort($cochees); $noms_coches = array_map(fn($code) => $briques[$code]['nom'] ?? $code, array_keys($cochees)); ?>
    <p><?= $noms_coches ? e(implode(', ', $noms_coches)) : '<span class="discret">Aucune brique.</span>' ?></p>
  <?php elseif (!$briques): ?>
    <p class="discret">Aucune brique disponible pour l'instant.</p>
  <?php else: ?>
    <form method="post" class="formulaire">
      <?= champ_csrf() ?>
      <input type="hidden" name="action" value="briques">
      <p class="aide">Les briques cochées deviennent les onglets du module, dans cet ordre. Range-les avec les flèches.</p>
      <ul class="liste liste-triable">
        <?php foreach ($briques as $code => $fiche): ?>
          <li>
            <?php afficher('fleches'); ?>
            <?php if (!empty($fiche['toujours'])): ?>
              <label class="case">
                <input type="checkbox" checked disabled>
                <input type="hidden" name="briques[]" value="<?= e($code) ?>">
                <?= e($fiche['nom']) ?> <span class="discret">(dans tous les modules)</span>
              </label>
            <?php else: ?>
              <label class="case">
                <input type="checkbox" name="briques[]" value="<?= e($code) ?>" <?= isset($cochees[$code]) ? 'checked' : '' ?>>
                <?= e($fiche['nom']) ?>
              </label>
            <?php endif; ?>
            <input type="hidden" name="ordre[]" value="<?= e($code) ?>">
          </li>
        <?php endforeach; ?>
      </ul>
      <button class="bouton">Enregistrer les briques</button>
    </form>
  <?php endif; ?>
</section>
