<?php
// Les groupes d'enfants, chacun relié à un poste du Planning : c'est le
// moniteur programmé à ce poste qui fait l'appel du groupe.
// Variables : $module, $groupes, $postes ([poste_id => nom], vide sans Planning)

/** La liste des postes, avec celui du groupe choisi. */
$choix_poste = function (?int $choisi) use ($postes): string {
    $html = '<select name="poste_id" aria-label="Poste qui fait l\'appel"><option value="0">Aucun poste</option>';
    foreach ($postes as $id => $nom) {
        $html .= '<option value="' . (int) $id . '"' . ($id === $choisi ? ' selected' : '') . '>' . e($nom) . '</option>';
    }
    return $html . '</select>';
};
?>
<?php afficher_brique('sous-onglets', ['module' => $module, 'actif' => 'groupes', 'gestion' => true]); ?>

<section class="carte">
  <h2>Groupes d'enfants</h2>
  <p class="aide">Chaque groupe est relié à un poste du Planning : le moniteur programmé à ce poste un dimanche fait l'appel de ce groupe.
    <?php if (!$postes): ?><strong>Il n'y a pas encore de postes dans le Planning de ce module</strong> : seuls le responsable et les admins pourront faire l'appel.<?php endif; ?></p>

  <?php if (!$groupes): ?>
    <p class="discret">Aucun groupe pour l'instant.</p>
  <?php else: ?>
    <ul class="liste">
      <?php foreach ($groupes as $rang => $g): ?>
        <li>
          <?php afficher('fleches-formulaire', ['champ' => 'groupe_id', 'id' => $g['id'],
              'premier' => $rang === 0, 'dernier' => $rang === count($groupes) - 1]); ?>
          <form method="post" class="formulaire-poste">
            <?= champ_csrf() ?>
            <input type="hidden" name="action" value="modifier">
            <input type="hidden" name="groupe_id" value="<?= (int) $g['id'] ?>">
            <input name="nom" value="<?= e($g['nom']) ?>" maxlength="<?= ENFANTS_LONGUEUR_GROUPE ?>" aria-label="Nom du groupe">
            <?= $choix_poste($g['poste_id'] !== null ? (int) $g['poste_id'] : null) ?>
            <button class="bouton bouton-petit bouton-secondaire">Enregistrer</button>
          </form>
          <form method="post" onsubmit="return confirm(<?= e(json_encode('Supprimer le groupe « ' . $g['nom'] . ' » ? Ses enfants seront « sans groupe » ; ses appels passés restent dans l\'historique.')) ?>);">
            <?= champ_csrf() ?>
            <input type="hidden" name="action" value="supprimer">
            <input type="hidden" name="groupe_id" value="<?= (int) $g['id'] ?>">
            <button class="bouton-lien">Supprimer</button>
          </form>
        </li>
      <?php endforeach; ?>
    </ul>
  <?php endif; ?>

  <details class="ajouter-responsable"<?= !$groupes ? ' open' : '' ?>>
    <summary>+ Ajouter un groupe</summary>
    <form method="post" class="formulaire-poste">
      <?= champ_csrf() ?>
      <input type="hidden" name="action" value="creer">
      <input name="nom" maxlength="<?= ENFANTS_LONGUEUR_GROUPE ?>" placeholder="Ex : Groupe 1 – les petits" aria-label="Nom du nouveau groupe" required>
      <?= $choix_poste(null) ?>
      <button class="bouton bouton-petit">Ajouter</button>
    </form>
  </details>
</section>
