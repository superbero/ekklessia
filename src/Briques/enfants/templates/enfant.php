<?php
// Ajouter ou modifier un enfant.
// Variables : $module, $enfant (null = ajout), $saisie, $erreurs ([champ => message]), $groupes, $liste

$erreur = fn(string $champ): string => isset($erreurs[$champ]) ? '<p class="erreur-champ">' . e($erreurs[$champ]) . '</p>' : '';
$classe = fn(string $champ): string => isset($erreurs[$champ]) ? ' en-erreur' : '';
/** Un champ texte simple, avec son étiquette et son erreur. */
$champ = function (string $nom, string $etiquette, string $type = 'text', string $extra = '') use ($saisie, $erreur, $classe): string {
    return '<div class="champ' . $classe($nom) . '"><label for="' . $nom . '">' . e($etiquette) . '</label>'
        . '<input type="' . $type . '" id="' . $nom . '" name="' . $nom . '" value="' . e($saisie[$nom]) . '"' . $extra . '>'
        . $erreur($nom) . '</div>';
};
?>
<p class="fil-dossiers"><a href="<?= e($liste) ?>">Enfants</a> › <?= $enfant === null ? 'Ajouter un enfant' : e($enfant['prenom'] . ' ' . $enfant['nom']) ?></p>

<form method="post" class="formulaire" novalidate>
  <?= champ_csrf() ?>
  <input type="hidden" name="action" value="enregistrer">

  <?php if ($erreurs): ?>
    <p class="message message-erreur">Certaines informations sont à corriger (en rouge).</p>
  <?php endif; ?>

  <section class="carte formulaire">
    <h2>L'enfant</h2>
    <div class="deux-colonnes">
      <?= $champ('prenom', 'Prénom', 'text', ' maxlength="100" autocomplete="off"') ?>
      <?= $champ('nom', 'Nom', 'text', ' maxlength="100" autocomplete="off"') ?>
    </div>
    <div class="deux-colonnes">
      <?= $champ('date_naissance', 'Date de naissance', 'date', ' max="' . date('Y-m-d') . '"') ?>
      <div class="champ">
        <label for="groupe_id">Groupe</label>
        <select id="groupe_id" name="groupe_id">
          <option value="0">Sans groupe</option>
          <?php foreach ($groupes as $g): ?>
            <option value="<?= (int) $g['id'] ?>"<?= (string) $g['id'] === (string) $saisie['groupe_id'] ? ' selected' : '' ?>><?= e($g['nom']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
    </div>
  </section>

  <section class="carte formulaire">
    <h2>Parents</h2>
    <div class="deux-colonnes">
      <?= $champ('parent1_nom', 'Parent 1 : prénom et nom', 'text', ' maxlength="' . ENFANTS_LONGUEUR_PARENT . '" autocomplete="off"') ?>
      <?= $champ('parent1_telephone', 'Parent 1 : téléphone', 'tel', ' autocomplete="off"') ?>
    </div>
    <div class="deux-colonnes">
      <?= $champ('parent2_nom', 'Parent 2 : prénom et nom (facultatif)', 'text', ' maxlength="' . ENFANTS_LONGUEUR_PARENT . '" autocomplete="off"') ?>
      <?= $champ('parent2_telephone', 'Parent 2 : téléphone (facultatif)', 'tel', ' autocomplete="off"') ?>
    </div>
  </section>

  <section class="carte formulaire">
    <h2>À savoir</h2>
    <div class="champ<?= $classe('a_savoir') ?>">
      <label for="a_savoir">Allergies, santé, ce que les moniteurs doivent savoir (facultatif)</label>
      <textarea id="a_savoir" name="a_savoir" rows="3" maxlength="<?= ENFANTS_LONGUEUR_A_SAVOIR ?>"><?= e($saisie['a_savoir']) ?></textarea>
      <?= $erreur('a_savoir') ?>
    </div>
  </section>

  <section class="carte formulaire">
    <h2>Accord des parents</h2>
    <div class="champ<?= $classe('accord') ?>">
      <label class="case"><input type="checkbox" name="accord" value="1"<?= $saisie['accord'] ? ' checked' : '' ?>>
        Les parents ont donné leur accord pour que ces informations soient enregistrées</label>
      <?= $erreur('accord') ?>
    </div>
    <div class="champ champ-date-accord">
      <label for="accord_le">Date de l'accord</label>
      <input type="date" id="accord_le" name="accord_le" value="<?= e($saisie['accord_le']) ?>" max="<?= date('Y-m-d') ?>">
    </div>
  </section>

  <p class="boutons-article">
    <button class="bouton">Enregistrer</button>
    <a class="bouton-lien" href="<?= e($liste) ?>">Annuler</a>
  </p>
</form>

<?php if ($enfant !== null): ?>
  <section class="carte carte-danger">
    <h2>Retirer de la liste</h2>
    <p class="aide">Ses informations sont effacées. Ses présences passées restent dans les fichiers d'appel.</p>
    <form method="post" onsubmit="return confirm(<?= e(json_encode('Retirer ' . $enfant['prenom'] . ' ' . $enfant['nom'] . ' de la liste ?')) ?>);">
      <?= champ_csrf() ?>
      <input type="hidden" name="action" value="supprimer">
      <button class="bouton bouton-danger bouton-petit">Retirer <?= e($enfant['prenom']) ?></button>
    </form>
  </section>
<?php endif; ?>
