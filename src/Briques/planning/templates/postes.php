<?php
// Catalogue de postes du module.
// Variables : $module, $postes (id, nom), $erreur_creation, $nom_saisi
?>
<?php afficher_brique('sous-onglets', ['module' => $module, 'actif' => 'postes']); ?>

<section class="carte">
  <h2>Postes de <?= e($module['nom']) ?></h2>
  <p class="aide">Chaque poste est attendu à chaque culte ; on peut le marquer « pas besoin » pour un culte précis.
    Qui sait tenir chaque poste se coche dans l'onglet Équipe : ces personnes sont proposées en premier.
    Les flèches rangent les postes dans l'ordre où ils apparaissent quand on organise un culte.</p>

  <?php if (!$postes): ?>
    <p class="discret">Aucun poste pour l'instant.</p>
  <?php else: ?>
    <ul class="liste">
      <?php foreach ($postes as $rang => $poste): ?>
        <li>
          <?php afficher('fleches-formulaire', ['champ' => 'poste_id', 'id' => $poste['id'],
              'premier' => $rang === 0, 'dernier' => $rang === count($postes) - 1]); ?>
          <form method="post" class="renommer-role">
            <?= champ_csrf() ?>
            <input type="hidden" name="action" value="renommer">
            <input type="hidden" name="poste_id" value="<?= (int) $poste['id'] ?>">
            <input name="nom" value="<?= e($poste['nom']) ?>" maxlength="<?= PLANNING_LONGUEUR_POSTE ?>" aria-label="Nom du poste">
            <button class="bouton bouton-petit bouton-secondaire">Renommer</button>
          </form>
          <form method="post" onsubmit="return confirm(<?= e(json_encode('Supprimer le poste « ' . $poste['nom'] . ' » ? Les personnes prévues à ce poste, même aux cultes passés, seront effacées du planning.')) ?>);">
            <?= champ_csrf() ?>
            <input type="hidden" name="action" value="supprimer">
            <input type="hidden" name="poste_id" value="<?= (int) $poste['id'] ?>">
            <button class="bouton-lien">Supprimer</button>
          </form>
        </li>
      <?php endforeach; ?>
    </ul>
  <?php endif; ?>

  <?php /* Une simple ligne qui se déplie : créer un poste n'a pas besoin d'un cadre entier */ ?>
  <details class="ajouter-responsable"<?= $erreur_creation ? ' open' : '' ?>>
    <summary>+ Ajouter un poste</summary>
    <form method="post" class="renommer-role" novalidate>
      <?= champ_csrf() ?>
      <input type="hidden" name="action" value="creer">
      <input name="nom" value="<?= e($nom_saisi) ?>" maxlength="<?= PLANNING_LONGUEUR_POSTE ?>" placeholder="Ex : piano, chant, son, projection…" aria-label="Nom du nouveau poste"<?= $erreur_creation ? ' class="en-erreur-champ"' : '' ?>>
      <button class="bouton bouton-petit">Ajouter</button>
    </form>
    <?php if ($erreur_creation): ?><p class="erreur-champ"><?= e($erreur_creation) ?></p><?php endif; ?>
  </details>
</section>
