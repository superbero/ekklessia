<?php
// Planning du module : une carte par culte à venir.
// Variables : $module, $cultes, $postes, $grille (culte_id => poste_id => affectes/inutile/refus), $gestion, $moi,
//             $passes (derniers cultes terminés, pour ceux qui gèrent : ils restent modifiables),
//             $types_ajoutables (sortes de cultes que la personne peut ajouter), $erreurs_culte, $saisie_culte
?>
<?php if ($gestion) afficher_brique('sous-onglets', ['module' => $module, 'actif' => 'planning']); ?>

<?php if (!$postes): ?>
  <section class="carte">
    <p class="discret">Ce module n'a pas encore de postes.</p>
    <?php if ($gestion): ?>
      <p><a class="bouton" href="<?= e(url_module($module['slug'], 'planning', 'postes')) ?>">Créer les postes</a></p>
    <?php endif; ?>
  </section>
<?php elseif (!$cultes): ?>
  <section class="carte"><p class="discret">Aucun culte à venir.</p></section>
<?php endif; ?>

<?php if ($postes): ?>
  <?php foreach ($cultes as $culte): ?>
    <?php $cases = $grille[(int) $culte['id']] ?? []; ?>
    <section class="carte carte-culte">
      <div class="tete-culte">
        <div>
          <h2><?= e(planning_nom_culte($culte)) ?></h2>
          <p class="discret"><?= e(heure_courte($culte['heure_debut'])) ?> – <?= e(heure_courte($culte['heure_fin'])) ?></p>
        </div>
        <?php if ($gestion): ?>
          <a class="bouton bouton-petit" href="<?= e(url_module($module['slug'], 'planning', 'culte') . '?id=' . (int) $culte['id']) ?>">Organiser</a>
        <?php endif; ?>
      </div>

      <?php afficher_brique('grille-culte', ['postes' => $postes, 'cases' => $cases, 'culte' => $culte, 'module' => $module, 'moi' => $moi]); ?>
    </section>
  <?php endforeach; ?>
<?php endif; ?>

<?php if ($types_ajoutables): ?>
  <section class="carte">
    <?php /* Une ligne qui se déplie : rare, elle n'a pas besoin d'un formulaire toujours ouvert */ ?>
    <details class="ajouter-responsable"<?= $erreurs_culte ? ' open' : '' ?>>
      <summary>+ Ajouter un culte</summary>
      <p class="aide">Les dimanches se créent tout seuls. Ici : un culte spécial (Noël…)<?= isset($types_ajoutables['soiree_louange']) ? ' ou une soirée louange' : '' ?>.
        Il sert à tous les services.</p>
      <form method="post" class="formulaire" novalidate>
        <?= champ_csrf() ?>
        <input type="hidden" name="action" value="ajouter_culte">
        <?php if (count($types_ajoutables) > 1): ?>
          <fieldset class="champ">
            <legend>Sorte</legend>
            <?php foreach ($types_ajoutables as $type => $libelle): ?>
              <label class="case"><input type="radio" name="type" value="<?= e($type) ?>" <?= $saisie_culte['type'] === $type ? 'checked' : '' ?>> <?= e($libelle) ?></label>
            <?php endforeach; ?>
            <?php if (isset($erreurs_culte['type'])): ?><p class="erreur-champ"><?= e($erreurs_culte['type']) ?></p><?php endif; ?>
          </fieldset>
        <?php else: ?>
          <input type="hidden" name="type" value="special">
          <?php if (isset($erreurs_culte['type'])): ?><p class="erreur-champ"><?= e($erreurs_culte['type']) ?></p><?php endif; ?>
        <?php endif; ?>
        <div class="champ<?= isset($erreurs_culte['date']) ? ' en-erreur' : '' ?>">
          <label for="date_culte">Date</label>
          <input type="date" id="date_culte" name="date" value="<?= e($saisie_culte['date']) ?>" min="<?= e(date('Y-m-d')) ?>">
          <?php if (isset($erreurs_culte['date'])): ?><p class="erreur-champ"><?= e($erreurs_culte['date']) ?></p><?php endif; ?>
        </div>
        <div class="deux-colonnes">
          <div class="champ<?= isset($erreurs_culte['heures']) ? ' en-erreur' : '' ?>">
            <label for="debut_culte">Début</label>
            <input type="time" id="debut_culte" name="debut" value="<?= e($saisie_culte['debut']) ?>">
          </div>
          <div class="champ<?= isset($erreurs_culte['heures']) ? ' en-erreur' : '' ?>">
            <label for="fin_culte">Fin</label>
            <input type="time" id="fin_culte" name="fin" value="<?= e($saisie_culte['fin']) ?>">
          </div>
        </div>
        <?php if (isset($erreurs_culte['heures'])): ?><p class="erreur-champ"><?= e($erreurs_culte['heures']) ?></p><?php endif; ?>
        <div class="champ<?= isset($erreurs_culte['titre']) ? ' en-erreur' : '' ?>">
          <label for="titre_culte">Titre (facultatif)</label>
          <input id="titre_culte" name="titre" value="<?= e($saisie_culte['titre']) ?>" maxlength="100" placeholder="Ex : Culte de Noël">
          <?php if (isset($erreurs_culte['titre'])): ?><p class="erreur-champ"><?= e($erreurs_culte['titre']) ?></p><?php endif; ?>
        </div>
        <button class="bouton">Ajouter le culte</button>
      </form>
    </details>
  </section>
<?php endif; ?>

<?php if ($passes && $postes): ?>
  <section class="carte">
    <h2>Cultes passés</h2>
    <p class="aide">Tu peux encore corriger le planning d'un culte terminé.</p>
    <ul class="liste">
      <?php foreach ($passes as $culte): ?>
        <li>
          <span><?= e(planning_nom_culte($culte)) ?></span>
          <a class="bouton bouton-petit bouton-secondaire" href="<?= e(url_module($module['slug'], 'planning', 'culte') . '?id=' . (int) $culte['id']) ?>">Voir / corriger</a>
        </li>
      <?php endforeach; ?>
    </ul>
  </section>
<?php endif; ?>
