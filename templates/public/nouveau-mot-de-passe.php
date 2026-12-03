<?php
// Choisir un nouveau mot de passe (ou : le lien n'est plus bon).
// Variables : $lien (ou null), $jeton, $erreurs
$erreur = fn(string $c): string => isset($erreurs[$c]) ? '<p class="erreur-champ">' . e($erreurs[$c]) . '</p>' : '';
?>
<?php if ($lien === null): ?>
  <p class="message message-erreur" role="alert">Ce lien n'est plus valable : il a déjà servi, ou il a plus d'une heure.</p>
  <p><a class="bouton bouton-large" href="/mot-de-passe-oublie">Recevoir un nouveau lien</a></p>
<?php else: ?>
  <p class="aide">Bonjour <?= e($lien['prenom']) ?>, choisis ton nouveau mot de passe.</p>
  <form method="post" class="formulaire" novalidate>
    <?= champ_csrf() ?>
    <input type="hidden" name="jeton" value="<?= e($jeton) ?>">
    <div class="champ<?= isset($erreurs['nouveau']) ? ' en-erreur' : '' ?>">
      <label for="nouveau">Nouveau mot de passe</label>
      <input type="password" id="nouveau" name="nouveau" autocomplete="new-password" required autofocus>
      <p class="aide">8 caractères minimum, avec une minuscule, une majuscule, un chiffre et un symbole.</p>
      <?= $erreur('nouveau') ?>
    </div>
    <div class="champ<?= isset($erreurs['confirmation']) ? ' en-erreur' : '' ?>">
      <label for="confirmation">Le même, encore une fois</label>
      <input type="password" id="confirmation" name="confirmation" autocomplete="new-password" required>
      <?= $erreur('confirmation') ?>
    </div>
    <button class="bouton bouton-large">Enregistrer</button>
  </form>
<?php endif; ?>
