<?php
// La to-do d'un bloc : une ligne par tâche, partagée par les projets et
// par Administration (leçon n°7 : un seul fichier pour les deux).
// Une tâche « Fait » est rayée sur toute la ligne. La date vient en premier
// (demande de Shirel) : les tâches sont rangées par date, la plus proche en haut.
// Pas de tâche : rien du tout, le formulaire d'ajout suffit.
// Variables :
//   $taches         les tâches du bloc
//   $membres        les membres du module pour la colonne « Qui »,
//                   ou null : pas de colonne (Administration, c'est le service qui est visé)
//   $changer_etat   la personne peut changer le statut
//   $modifier       la personne peut modifier et supprimer les tâches

$avec_qui = $membres !== null;
?>
<?php if ($taches): ?>
  <ul class="taches<?= $avec_qui ? '' : ' taches-sans-qui' ?>">
    <li class="tache tete-taches" aria-hidden="true">
      <span>Pour le</span>
      <span>Tâche</span>
      <?php if ($avec_qui): ?><span>Qui</span><?php endif; ?>
      <span>Statut</span>
      <span></span>
    </li>
    <?php foreach ($taches as $t): ?>
      <li class="tache etat-<?= e($t['etat']) ?>">
        <span class="tache-date<?= projets_en_retard($t) ? ' en-retard' : '' ?>" data-libelle="Pour le"><?= $t['echeance'] !== null ? e(projets_date_courte($t['echeance'])) : '—' ?></span>
        <span class="tache-texte"><?= e($t['texte']) ?></span>
        <?php if ($avec_qui): ?>
          <span class="tache-qui" data-libelle="Qui"><?= $t['qui'] !== null ? e($t['qui']) : '—' ?></span>
        <?php endif; ?>

        <?php if ($changer_etat): ?>
          <form method="post" class="form-etat">
            <?= champ_csrf() ?>
            <input type="hidden" name="action" value="etat">
            <input type="hidden" name="tache_id" value="<?= (int) $t['id'] ?>">
            <select name="etat" class="choix-etat" data-envoi-auto aria-label="Statut de « <?= e($t['texte']) ?> »">
              <?php foreach (PROJETS_ETATS as $valeur => $libelle): ?>
                <option value="<?= e($valeur) ?>"<?= $valeur === $t['etat'] ? ' selected' : '' ?>><?= e($libelle) ?></option>
              <?php endforeach; ?>
            </select>
            <noscript><button class="bouton bouton-petit bouton-secondaire">OK</button></noscript>
          </form>
        <?php else: ?>
          <span class="badge badge-etat"><?= e(PROJETS_ETATS[$t['etat']]) ?></span>
        <?php endif; ?>

        <?php if ($modifier): ?>
          <details class="modifier-tache">
            <summary class="bouton-lien">Modifier</summary>
            <form method="post" class="formulaire-tache">
              <?= champ_csrf() ?>
              <input type="hidden" name="action" value="modifier_tache">
              <input type="hidden" name="tache_id" value="<?= (int) $t['id'] ?>">
              <input type="date" name="echeance" value="<?= e($t['echeance'] ?? '') ?>" aria-label="Pour le">
              <input name="texte" value="<?= e($t['texte']) ?>" maxlength="<?= PROJETS_LONGUEUR_TACHE ?>" required aria-label="Tâche">
              <?php if ($avec_qui): ?>
                <?php afficher_brique('choix-qui', ['membres' => $membres, 'choisi' => $t['qui_id'] !== null ? (int) $t['qui_id'] : 0]); ?>
              <?php endif; ?>
              <button class="bouton bouton-petit">Enregistrer</button>
            </form>
            <form method="post" onsubmit="return confirm(<?= e(json_encode('Supprimer la tâche « ' . $t['texte'] . ' » ?')) ?>);">
              <?= champ_csrf() ?>
              <input type="hidden" name="action" value="supprimer_tache">
              <input type="hidden" name="tache_id" value="<?= (int) $t['id'] ?>">
              <button class="bouton-lien bouton-lien-rouge">Supprimer la tâche</button>
            </form>
          </details>
        <?php else: ?>
          <span></span>
        <?php endif; ?>
      </li>
    <?php endforeach; ?>
  </ul>
<?php endif; ?>
