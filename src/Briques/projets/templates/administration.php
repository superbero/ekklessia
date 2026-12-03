<?php
// Projets dans Administration : la to-do des responsables, un bloc par
// service. Les admins voient tous les services, ajoutent et modifient ;
// un responsable ne voit que ses services et change seulement le statut.
// Blocs compacts (demande de Shirel) : sur une ligne le service et son
// responsable, sur la suivante la nouvelle tâche et sa date.
// Variables : $module, $services, $taches ([service_id => tâches]), $admin
?>
<?php if (!$services): ?>
  <section class="carte"><p class="discret">Aucun service pour l'instant.</p></section>
<?php endif; ?>

<?php foreach ($services as $s): $id = (int) $s['id']; $liste = $taches[$id] ?? []; ?>
  <section class="carte carte-service" id="service-<?= $id ?>">
    <div class="tete-service-taches">
      <h2><?= e($s['nom']) ?></h2>
      <span class="discret"><?= $s['responsables'] !== '' ? e($s['responsables']) : 'pas de responsable' ?></span>
    </div>

    <?php afficher_brique('taches', ['taches' => $liste, 'membres' => null, 'changer_etat' => true, 'modifier' => $admin]); ?>

    <?php if ($admin): ?>
      <form method="post" class="ajout-tache ajout-tache-service">
        <?= champ_csrf() ?>
        <input type="hidden" name="action" value="ajouter_tache">
        <input type="hidden" name="service_id" value="<?= $id ?>">
        <input type="date" name="echeance" aria-label="Pour le (facultatif)" title="Pour le (facultatif)">
        <input name="texte" placeholder="Nouvelle tâche" maxlength="<?= PROJETS_LONGUEUR_TACHE ?>" required aria-label="Nouvelle tâche pour <?= e($s['nom']) ?>">
        <button class="bouton bouton-petit">Ajouter</button>
      </form>
    <?php endif; ?>
  </section>
<?php endforeach; ?>
