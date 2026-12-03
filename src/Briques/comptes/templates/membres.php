<?php
// Brique Comptes : tous les comptes validés, et les droits d'admin.
// Variables : $module, $actifs, $moi (id de la personne connectée), $admin (peut modifier), $nb_demandes
?>
<?php afficher_brique('sous-onglets', ['module' => $module, 'actif' => 'comptes', 'nb_demandes' => $nb_demandes]); ?>

<section class="carte">
  <h2>Comptes validés (<?= count($actifs) ?>)</h2>
  <ul class="liste">
    <?php foreach ($actifs as $compte): ?>
      <?php $nom_complet = $compte['prenom'] . ' ' . $compte['nom']; ?>
      <li>
        <span>
          <strong><?= e($nom_complet) ?></strong>
          <?php if ($compte['est_admin']): ?><span class="badge">Admin</span><?php endif; ?><br>
          <span class="discret"><?= e($compte['email']) ?></span>
        </span>
        <?php if ($admin): ?>
        <span class="actions-ligne">
          <?php if ($compte['est_admin']): ?>
            <?php afficher_brique('bouton', ['membre_id' => $compte['id'], 'action' => 'retirer_admin',
                'texte' => 'Retirer admin', 'classe' => 'bouton-secondaire',
                'confirmation' => (int) $compte['id'] === $moi
                    ? 'Retirer tes propres droits d\'admin ? Tu n\'auras plus accès à cette page.'
                    : 'Retirer les droits d\'admin de ' . $nom_complet . ' ?']); ?>
          <?php else: ?>
            <?php afficher_brique('bouton', ['membre_id' => $compte['id'], 'action' => 'nommer_admin',
                'texte' => 'Nommer admin', 'classe' => 'bouton-secondaire',
                'confirmation' => 'Nommer ' . $nom_complet . ' admin ? Un admin a accès à tout Ekklesia.']); ?>
          <?php endif; ?>
        </span>
        <?php endif; ?>
      </li>
    <?php endforeach; ?>
  </ul>
</section>
