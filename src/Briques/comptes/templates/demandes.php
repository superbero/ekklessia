<?php
// Brique Comptes : les demandes, une carte par personne.
// Variables : $module, $personnes (voir demandes_a_traiter), $admin, $nb_demandes,
//             $mes_services (ids des services du responsable, ou null pour un admin)
?>
<?php afficher_brique('sous-onglets', ['module' => $module, 'actif' => 'demandes', 'nb_demandes' => $nb_demandes]); ?>

<?php if (!$personnes): ?>
  <section class="carte">
    <p class="discret">Rien à traiter : aucune inscription ni demande en attente<?= $admin ? '' : ' pour tes services' ?>.</p>
  </section>
<?php endif; ?>

<?php foreach ($personnes as $p): ?>
  <?php $nom_complet = $p['prenom'] . ' ' . $p['nom']; ?>
  <section class="carte carte-demande">
    <h2><?= e($nom_complet) ?></h2>
    <p class="discret">
      <?= e($p['email']) ?> · <?= e(afficher_telephone($p['telephone'])) ?>
      · inscrit le <?= e(date('d/m/Y', strtotime($p['cree_le']))) ?>
    </p>

    <ul class="liste">
      <?php /* 1. L'inscription */ ?>
      <li>
        <?php if ($p['statut'] === 'en_attente' && !$admin): ?>
          <span><strong>Inscription</strong> <span class="badge badge-attente">En attente de validation par un admin</span></span>
        <?php elseif ($p['statut'] === 'en_attente'): ?>
          <span><strong>Inscription</strong> <span class="badge badge-attente">À valider</span><br>
            <span class="aide">Vérifie que la personne fait bien partie de l'église.</span></span>
          <span class="actions-ligne">
            <?php afficher_brique('bouton', ['membre_id' => $p['id'], 'action' => 'valider', 'texte' => 'Valider']); ?>
            <?php afficher_brique('bouton', ['membre_id' => $p['id'], 'action' => 'refuser', 'texte' => 'Refuser',
                'classe' => 'bouton-danger',
                'confirmation' => 'Refuser l\'inscription de ' . $nom_complet . ' ? Le compte sera supprimé.']); ?>
          </span>
        <?php else: ?>
          <span><strong>Inscription</strong> <span class="badge badge-valide">Compte validé</span></span>
        <?php endif; ?>
      </li>

      <?php /* 2. Les modules demandés */ ?>
      <?php foreach ($p['demandes'] as $d): ?>
        <li>
          <span>
            <strong><?= e($d['nom']) ?></strong>
            <span class="discret">· <?= $d['type'] === 'groupe' ? 'groupe' : 'service' ?></span>
            <?php if ($d['type'] === 'groupe'): ?>
              <br><span class="aide">Un groupe se rejoint librement : rejoint automatiquement à la validation du compte.</span>
            <?php endif; ?>
          </span>
          <?php if ($d['type'] === 'service' && $mes_services !== null && $p['statut'] === 'en_attente'): ?>
            <span class="aide">Tu pourras décider une fois le compte validé.</span>
          <?php elseif ($d['type'] === 'service' && ($mes_services === null || in_array($d['module_id'], $mes_services, true))): ?>
            <span class="actions-ligne">
              <?php afficher_brique('bouton', ['membre_id' => $p['id'], 'module_id' => $d['module_id'],
                  'action' => 'accepter_demande', 'texte' => 'Accepter']); ?>
              <?php afficher_brique('bouton', ['membre_id' => $p['id'], 'module_id' => $d['module_id'],
                  'action' => 'refuser_demande', 'texte' => 'Refuser', 'classe' => 'bouton-secondaire',
                  'confirmation' => 'Refuser la demande de ' . $nom_complet . ' pour « ' . $d['nom'] . ' » ?']); ?>
            </span>
          <?php endif; ?>
        </li>
      <?php endforeach; ?>

      <?php if ($p['demandes'] === []): ?>
        <li><span class="discret">Aucun module demandé.</span></li>
      <?php endif; ?>
    </ul>
  </section>
<?php endforeach; ?>
