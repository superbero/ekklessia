<?php
// Organiser un culte : un bloc par poste, les personnes à cocher dedans,
// et un seul bouton « Enregistrer » en bas pour tout le culte.
// Variables : $module, $culte, $passe, $postes, $grille (poste_id => affectes/inutile/refus),
//             $candidats (poste_id => membres avec sait_le_faire, indisponible),
//             $en_attente (personnes à confirmer), $liste, $ici, $admin,
//             $a_prevenir (personnes programmées, avec leur lien WhatsApp), $message_groupe
?>
<p><a href="<?= e($liste) ?>">← Planning</a></p>

<section class="carte">
  <h2><?= e(planning_nom_culte($culte)) ?></h2>
  <p class="discret"><?= e(heure_courte($culte['heure_debut'])) ?> – <?= e(heure_courte($culte['heure_fin'])) ?>
    <?php if ($passe): ?> · <strong>terminé</strong> : tu peux encore corriger son planning<?php endif; ?></p>
  <?php if (!$postes): ?>
    <p class="discret">Ce module n'a pas encore de postes.
      <a href="<?= e(url_module($module['slug'], 'planning', 'postes')) ?>">Créer les postes</a></p>
  <?php else: ?>
    <p class="aide">Coche les personnes de chaque poste, puis « Enregistrer » en bas. Celles qui savent tenir le poste
      (onglet Équipe) sont en premier.</p>
  <?php endif; ?>
</section>

<?php if ($en_attente): ?>
  <section class="carte carte-alerte" role="alert">
    <h2>À confirmer</h2>
    <p class="aide">Tout le reste du planning est enregistré. Ces personnes n'ont pas encore été ajoutées :</p>
    <form method="post" class="formulaire">
      <?= champ_csrf() ?>
      <input type="hidden" name="action" value="confirmer">
      <?php foreach ($en_attente as $a): ?>
        <label class="case case-alerte">
          <input type="checkbox" name="confirmer[]" value="<?= (int) $a['poste_id'] ?>:<?= (int) $a['membre_id'] ?>" checked>
          <span><strong><?= e($a['nom']) ?></strong> — <?= e($a['poste']) ?><br>
            <?php foreach ($a['messages'] as $message): ?><span class="aide"><?= e($message) ?></span><br><?php endforeach; ?>
          </span>
        </label>
      <?php endforeach; ?>
      <div class="actions-ligne actions-alerte">
        <button class="bouton bouton-petit">Valider quand même</button>
        <?php /* Retour sur le planning, déjà enregistré pour tout le reste, pour cocher quelqu'un d'autre */ ?>
        <a class="bouton bouton-petit bouton-secondaire" href="<?= e($ici . '#poste-' . (int) $en_attente[0]['poste_id']) ?>">Choisir quelqu'un d'autre</a>
      </div>
    </form>
  </section>
<?php endif; ?>

<?php if ($postes): ?>
<form method="post" class="planning-culte">
  <?= champ_csrf() ?>
  <input type="hidden" name="action" value="enregistrer">

  <section class="carte carte-postes">
    <?php foreach ($postes as $poste): ?>
      <?php $pid = (int) $poste['id']; $case = $grille[$pid]; $coches = array_column($case['affectes'], 'id'); ?>
      <div class="bloc-poste<?= $case['inutile'] ? ' poste-inutile' : '' ?>" id="poste-<?= $pid ?>">
        <div class="tete-poste">
          <strong><?= e($poste['nom']) ?></strong>
          <label class="pas-besoin">
            <input type="checkbox" name="inutile[<?= $pid ?>]" value="1" <?= $case['inutile'] ? 'checked' : '' ?>>
            Pas besoin ce culte
          </label>
        </div>
        <?php foreach ($case['refus'] as $nom): ?>
          <p class="refus"><?= e($nom) ?> a refusé ce service.</p>
        <?php endforeach; ?>

        <div class="pilules">
          <?php foreach ($candidats[$pid] as $m): ?>
            <label class="pilule<?= $m['sait_le_faire'] ? ' pilule-role' : '' ?><?= $m['indisponible'] ? ' pilule-alerte' : '' ?>">
              <input type="checkbox" name="poste[<?= $pid ?>][]" value="<?= (int) $m['id'] ?>"
                     <?= in_array((int) $m['id'], $coches, true) ? 'checked' : '' ?>>
              <span><?= e($m['prenom'] . ' ' . $m['nom']) ?>
                <?php if ($m['indisponible']): ?><small>indisponible</small><?php endif; ?>
              </span>
            </label>
          <?php endforeach; ?>
          <?php if (!$candidats[$pid]): ?><span class="discret">Personne dans ce service pour l'instant.</span><?php endif; ?>
        </div>
      </div>
    <?php endforeach; ?>
  </section>

  <div class="barre-enregistrer">
    <button class="bouton bouton-large">Enregistrer le planning</button>
  </div>
</form>
<?php endif; ?>

<?php if ($a_prevenir && !$passe): ?>
  <section class="carte">
    <h2>Prévenir l'équipe</h2>
    <p class="aide">Chaque bouton ouvre WhatsApp avec le message déjà écrit. Pense à enregistrer le planning avant.</p>
    <div class="liste-whatsapp">
      <?php foreach ($a_prevenir as $p): ?>
        <?php if ($p['lien']): ?>
          <a class="bouton bouton-petit bouton-secondaire" href="<?= e($p['lien']) ?>" target="_blank" rel="noopener"><?= e($p['prenom'] . ' ' . $p['nom']) ?></a>
        <?php else: ?>
          <span class="bouton bouton-petit bouton-secondaire desactive" title="Pas de numéro utilisable"><?= e($p['prenom'] . ' ' . $p['nom']) ?></span>
        <?php endif; ?>
      <?php endforeach; ?>
    </div>

    <p class="sous-titre-carte">Message pour le groupe</p>
    <textarea class="message-groupe" id="message-groupe" rows="<?= min(12, substr_count($message_groupe, "\n") + 2) ?>" readonly><?= e($message_groupe) ?></textarea>
    <button type="button" class="bouton bouton-petit" data-copier="#message-groupe">Copier le message</button>
  </section>
<?php endif; ?>

<?php if ($admin && !$passe): ?>
  <section class="carte carte-danger">
    <h2>Supprimer ce culte</h2>
    <p class="aide">Le culte disparaît pour <strong>tous les services</strong>, avec tout ce qu'ils y avaient prévu.</p>
    <form method="post" onsubmit="return confirm(<?= e(json_encode('Supprimer ' . planning_nom_culte($culte) . ' pour tous les services ?')) ?>);">
      <?= champ_csrf() ?>
      <input type="hidden" name="action" value="supprimer_culte">
      <button class="bouton bouton-danger">Supprimer le culte</button>
    </form>
  </section>
<?php endif; ?>
