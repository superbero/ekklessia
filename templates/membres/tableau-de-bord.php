<?php
// Contenu du tableau de bord (le layout est ajouté autour par afficher_page).
// Variables : $membre, $mes_services, $mes_fichiers, $blocs
?>
<p class="sous-titre">Bonjour <?= e($membre['prenom']) ?>.</p>

<!-- BLOC 1 : Les services -->
<section class="carte">
  <h2>Mes services</h2>
  <?php if ($mes_services): ?>
    <div class="grille-raccourcis">
      <?php foreach ($mes_services as $service): ?>
        <a class="raccourci"
           href="<?= e($service['destination']['url']) ?>"
           <?php if ($service['destination']['externe']): ?>
             target="_blank" rel="noopener noreferrer"
             title="Ouvrir <?= e($service['nom']) ?> dans un nouvel onglet"
           <?php endif; ?>>
          <?= icone($service['type'] === 'groupe' ? 'groupe' : 'module') ?>
          <span>
            <?= e($service['nom']) ?>
            <?php if ($service['destination']['externe']): ?>
              <span aria-hidden="true" class="lien-externe">↗</span>
            <?php endif; ?>
          </span>
        </a>
      <?php endforeach; ?>
    </div>
  <?php else: ?>
    <p class="discret">Tu ne fais encore partie d'aucun service.</p>
  <?php endif; ?>
</section>

<!-- BLOC 2 : Les fichiers des services -->
<section class="carte">
  <h2>Mes fichiers</h2>
  <?php if ($mes_fichiers): ?>
    <div class="grille-raccourcis">
      <?php foreach ($mes_fichiers as $fichier): ?>
        <a class="raccourci"
           href="<?= e($fichier['url']) ?>"
           title="Ouvrir les fichiers de <?= e($fichier['nom']) ?>">
          <?= icone('dossier') ?>
          <span>Fichiers <?= e($fichier['nom']) ?></span>
        </a>
      <?php endforeach; ?>
    </div>
  <?php else: ?>
    <p class="discret">Aucun accès aux fichiers pour l'instant.</p>
  <?php endif; ?>
</section>

<!-- BLOCS des briques (Prochains événements, etc.) -->
<?php foreach ($blocs as $bloc): ?>
  <section class="carte">
    <h2><?= e($bloc['titre']) ?></h2>
    <?= $bloc['contenu'] /* déjà échappé par le template de la brique */ ?>
  </section>
<?php endforeach; ?>

<!-- BLOC : Demandes en attente (pour les admins et responsables de services) -->
<?php if (!empty($demandes_en_attente)): ?>
<section class="carte">
  <h2>Demandes en attente <span class="badge-notif"><?= count($demandes_en_attente) ?></span></h2>
  <p class="discret">Ces personnes demandent à rejoindre un service que vous gérez. Décidez depuis Administration › Tous les comptes › Demandes.</p>
  <ul class="liste-demandes">
    <?php foreach ($demandes_en_attente as $personne): ?>
      <li>
        <strong><?= e($personne['prenom'] . ' ' . $personne['nom']) ?></strong>
        (<?= e($personne['email']) ?>)
        <?php if (!empty($personne['demandes'])): ?>
          – <?= implode(', ', array_map(fn($d) => e($d['nom']), $personne['demandes'])) ?>
        <?php endif; ?>
      </li>
    <?php endforeach; ?>
  </ul>
</section>
<?php endif; ?>
