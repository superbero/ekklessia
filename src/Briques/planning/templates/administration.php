<?php
// Planning dans Administration : pour chaque prochain culte, le planning
// complet de chaque service (la même vue que les membres dans leur module),
// avec le nombre de postes encore vides. Un responsable ne voit que ses services.
// Variables : $module, $cultes, $plannings (service, postes, grille), $moi
?>
<?php if (!$plannings): ?>
  <section class="carte"><p class="discret">Aucun service n'a encore de postes dans son Planning.</p></section>
<?php else: ?>
  <?php foreach ($cultes as $culte): ?>
    <section class="carte carte-culte">
      <div class="tete-culte">
        <div>
          <h2><?= e(planning_nom_culte($culte)) ?></h2>
          <p class="discret"><?= e(heure_courte($culte['heure_debut'])) ?> – <?= e(heure_courte($culte['heure_fin'])) ?></p>
        </div>
      </div>

      <?php foreach ($plannings as $p): ?>
        <?php $cases = $p['grille'][(int) $culte['id']] ?? []; $vides = planning_nombre_vides($cases); ?>
        <div class="planning-service">
          <div class="tete-service">
            <a href="<?= e(url_module($p['service']['slug'], 'planning', 'culte') . '?id=' . (int) $culte['id']) ?>"><?= e($p['service']['nom']) ?></a>
            <?php if ($vides > 0): ?>
              <span class="texte-attente"><?= $vides ?> vide<?= $vides > 1 ? 's' : '' ?></span>
            <?php else: ?>
              <span class="texte-complet">Complet</span>
            <?php endif; ?>
          </div>
          <?php afficher_brique('grille-culte', ['postes' => $p['postes'], 'cases' => $cases, 'culte' => $culte,
              'module' => $p['service'], 'moi' => $moi]); ?>
        </div>
      <?php endforeach; ?>
    </section>
  <?php endforeach; ?>
<?php endif; ?>
