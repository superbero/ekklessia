<?php
// Formulaire de connexion.
// Variables : $erreur (ou null), $email, $rester_connecte
?>
<form method="post" class="formulaire" novalidate>
  <?= champ_csrf() ?>

  <?php if ($erreur): ?>
    <p class="message message-erreur" role="alert"><?= e($erreur) ?></p>
  <?php endif; ?>

  <div class="champ">
    <label for="email">Email</label>
    <input type="email" id="email" name="email" value="<?= e($email) ?>" autocomplete="email" required autofocus>
  </div>

  <div class="champ">
    <label for="mot_de_passe">Mot de passe</label>
    <input type="password" id="mot_de_passe" name="mot_de_passe" autocomplete="current-password" required>
    <a class="lien-oubli" href="/mot-de-passe-oublie">Mot de passe oublié ?</a>
  </div>

  <label class="case">
    <input type="checkbox" name="rester_connecte" value="1"<?= $rester_connecte ? ' checked' : '' ?>>
    Rester connecté
  </label>

  <button class="bouton bouton-large">Se connecter</button>
</form>

<p class="lien-bas">Pas encore de compte ? <a href="/inscription">Créer un compte</a></p>
