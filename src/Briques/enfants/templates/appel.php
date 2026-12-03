<?php
// L'appel d'un groupe : un enfant = une pastille à toucher (cochée = présent).
// Variables : $module, $gestion, $date, $aujourdhui, $groupes (ceux qu'on peut appeler),
//   $groupe (affiché), $appel (déjà fait ?), $liste ([enfant_id => nom, present]),
//   $adresse (fn(groupe_id) => url), $a_des_groupes
// Pas de liste des derniers appels ici : ils sont tous dans les fichiers
// « Appel » et « Présences » de l'onglet Fichiers (décision de Shirel).
?>
<?php afficher_brique('sous-onglets', ['module' => $module, 'actif' => 'appel', 'gestion' => $gestion]); ?>

<?php if ($gestion): ?>
  <form method="get" class="choix-jour-appel">
    <label for="date">Jour de l'appel</label>
    <input type="date" id="date" name="date" value="<?= e($date) ?>" max="<?= e($aujourdhui) ?>">
    <button class="bouton bouton-petit bouton-secondaire">Afficher</button>
  </form>
<?php endif; ?>

<?php if (!$a_des_groupes): ?>
  <section class="carte"><p class="discret">Il n'y a pas encore de groupes d'enfants.<?= $gestion ? ' Crée-les dans l\'onglet Groupes.' : ' Le responsable doit d\'abord les créer.' ?></p></section>
<?php elseif ($groupe === null): ?>
  <section class="carte">
    <p>Tu n'es programmé dans aucun groupe aujourd'hui.</p>
    <p class="aide">L'appel d'un groupe se fait par le moniteur programmé à son poste dans le Planning ce jour-là.</p>
  </section>
<?php else: ?>
  <?php if (count($groupes) > 1): ?>
    <nav class="sous-onglets" aria-label="Groupes">
      <?php foreach ($groupes as $g): ?>
        <a href="<?= e($adresse((int) $g['id'])) ?>"<?= (int) $g['id'] === (int) $groupe['id'] ? ' class="actif" aria-current="page"' : '' ?>><?= e($g['nom']) ?></a>
      <?php endforeach; ?>
    </nav>
  <?php endif; ?>

  <section class="carte">
    <h2><?= e($groupe['nom']) ?> · <?= e(date_longue($date)) ?></h2>
    <p class="discret etat-appel">
      <?php if ($appel !== null): ?>
        Appel fait par <?= e($appel['fait_par'] ?? 'un ancien membre') ?>, à <?= e(heure_courte(date('H:i', strtotime($appel['fait_le'])))) ?><?= substr($appel['fait_le'], 0, 10) !== $date ? ' le ' . e(date('d/m/Y', strtotime($appel['fait_le']))) : '' ?>. Tu peux le corriger.
      <?php else: ?>
        Appel pas encore fait. Touche les enfants présents.
      <?php endif; ?>
    </p>

    <?php if (!$liste): ?>
      <p class="discret">Aucun enfant dans ce groupe.</p>
    <?php else: ?>
      <form method="post">
        <?= champ_csrf() ?>
        <input type="hidden" name="action" value="enregistrer">
        <input type="hidden" name="groupe_id" value="<?= (int) $groupe['id'] ?>">
        <input type="hidden" name="date" value="<?= e($date) ?>">
        <div class="pilules pilules-appel">
          <?php foreach ($liste as $enfant_id => $enfant): ?>
            <label class="pilule">
              <input type="checkbox" name="presents[]" value="<?= (int) $enfant_id ?>"<?= $enfant['present'] ? ' checked' : '' ?>>
              <?= e($enfant['nom']) ?>
            </label>
          <?php endforeach; ?>
        </div>
        <p class="compteur-appel discret" data-compteur-appel></p>
        <button class="bouton">Enregistrer l'appel</button>
      </form>
    <?php endif; ?>
  </section>
<?php endif; ?>

<p class="aide">Tous les appels de l'année sont dans l'onglet <a href="<?= e(url_module($module['slug'], 'fichiers')) ?>">Fichiers</a> (« Appel » et « Présences »).</p>
