<?php
// Gestion d'équipe : chefs d'équipe + compétences.
// Variables : $module, $membres, $postes, $competences, $peut_nommer
?>
<?php afficher_brique('sous-onglets', ['module' => $module, 'actif' => 'equipe']); ?>

<?php if (!$membres): ?>
  <section class="carte"><p class="discret">Personne ne fait encore partie de ce module.</p></section>
<?php else: ?>

  <section class="carte">
    <h2>Chefs d'équipe</h2>
    <p class="aide">Un chef d'équipe peut gérer l'équipe dans Ekklesia et, une fois connecté à Setly,
      y apparaît comme chef. Il doit toujours rester au moins un chef.</p>

    <div class="liste-chefs">
      <?php foreach ($membres as $m): ?>
        <?php $mid = (int) $m['id']; $chef = $m['role_module'] === 'responsable'; ?>
        <div class="bloc-poste">
          <div class="tete-poste">
            <strong><?= e($m['prenom'] . ' ' . $m['nom']) ?></strong>
            <?php if ($chef): ?>
              <span class="badge badge-role">Chef d'équipe</span>
            <?php endif; ?>
          </div>
          <?php if ($peut_nommer): ?>
            <form method="post" style="margin: 8px 0 0;">
              <?= champ_csrf() ?>
              <input type="hidden" name="action" value="<?= $chef ? 'retirer' : 'nommer' ?>">
              <input type="hidden" name="membre_id" value="<?= $mid ?>">
              <button class="bouton bouton-secondaire bouton-petit">
                <?= $chef ? 'Retirer le rôle de chef' : 'Nommer chef d\'équipe' ?>
              </button>
            </form>
          <?php endif; ?>
        </div>
      <?php endforeach; ?>
    </div>
  </section>

  <?php if ($postes): ?>
    <form method="post" class="planning-culte">
      <?= champ_csrf() ?>
      <input type="hidden" name="action" value="enregistrer">

      <section class="carte carte-postes">
        <h2>Compétences</h2>
        <p class="aide">Coche ce que chacun sait tenir. Ces personnes seront proposées en premier
          pour remplir le poste, et leurs compétences s'afficheront à côté de leur nom dans Membres.
          Setly reçoit ces compétences automatiquement.</p>
        <?php foreach ($membres as $m): ?>
          <?php $mid = (int) $m['id']; $siens = $competences[$mid] ?? []; ?>
          <div class="bloc-poste">
            <div class="tete-poste"><strong><?= e($m['prenom'] . ' ' . $m['nom']) ?></strong></div>
            <div class="pilules">
              <?php foreach ($postes as $poste): ?>
                <label class="pilule">
                  <input type="checkbox" name="competences[<?= $mid ?>][]" value="<?= (int) $poste['id'] ?>"
                         <?= in_array((int) $poste['id'], $siens, true) ? 'checked' : '' ?>>
                  <span><?= e($poste['nom']) ?></span>
                </label>
              <?php endforeach; ?>
            </div>
          </div>
        <?php endforeach; ?>
      </section>

      <div class="barre-enregistrer">
        <button class="bouton bouton-large">Enregistrer les compétences</button>
      </div>
    </form>
  <?php else: ?>
    <section class="carte">
      <p class="discret">Aucune compétence pour l'instant. Crée la première ci-dessous.</p>
    </section>
  <?php endif; ?>

  <section class="carte">
    <h2>Nouvelle compétence</h2>
    <p class="aide">La compétence est ajoutée au module et peut être attribuée tout de suite
      aux personnes cochées.</p>
    <form method="post">
      <?= champ_csrf() ?>
      <input type="hidden" name="action" value="creer_competence">
      <p>
        <label for="nom_competence">Nom de la compétence</label><br>
        <input type="text" id="nom_competence" name="nom_competence" maxlength="60" required
               placeholder="Ex. Piano, Chantre, Son…">
      </p>
      <p class="aide">Attribuer tout de suite à :</p>
      <div class="pilules">
        <?php foreach ($membres as $m): ?>
          <label class="pilule">
            <input type="checkbox" name="membres[]" value="<?= (int) $m['id'] ?>">
            <span><?= e($m['prenom'] . ' ' . $m['nom']) ?></span>
          </label>
        <?php endforeach; ?>
      </div>
      <p><button class="bouton">Créer la compétence</button></p>
    </form>
  </section>

<?php endif; ?>
