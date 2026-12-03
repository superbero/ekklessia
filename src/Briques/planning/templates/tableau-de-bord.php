<?php
// Bloc « Mes prochains services » du Tableau de bord (prise « tableau_de_bord »).
// Une ligne par service : « Dimanche 15 novembre — Louange : chantre ».
// Variables : $services (culte, module, poste ; voir planning_mes_services)
?>
<?php if (!$services): ?>
  <p class="discret">Aucun service prévu pour l'instant.</p>
<?php else: ?>
  <ul class="liste">
    <?php foreach ($services as $s): ?>
      <?php
        $culte = ['id' => $s['culte_id'], 'date_culte' => $s['date_culte'], 'titre' => $s['titre']];
        $jour = date_longue($s['date_culte']);
      ?>
      <li>
        <span>
          <strong><?= e(mb_strtoupper(mb_substr($jour, 0, 1)) . mb_substr($jour, 1)) ?></strong>
          <?php if ($s['titre'] && $s['titre'] !== 'Culte'): ?><span class="discret">· <?= e($s['titre']) ?></span><?php endif; ?>
          — <a href="<?= e(url_module($s['slug'], 'planning')) ?>"><?= e($s['module']) ?></a> : <?= e($s['poste']) ?>
        </span>
        <?php /* Le Tableau de bord n'est dans aucune brique : on dit d'où vient le template */ ?>
        <?= rendre_template_brique('planning', 'bouton-refuser', [
            'culte'  => $culte,
            'poste'  => ['id' => $s['poste_id'], 'nom' => $s['poste']],
            'module' => ['nom' => $s['module'], 'slug' => $s['slug']],
            'retour' => '/tableau-de-bord',
        ]) ?>
      </li>
    <?php endforeach; ?>
  </ul>
<?php endif; ?>

<?php /* Raccourci vers Mes indisponibilités (décision du plan) : ce bloc n'existe que pour qui est dans un service avec Planning */ ?>
<p class="lien-indisponibilites"><a href="/mon-compte/indisponibilites">Mes indisponibilités →</a></p>
