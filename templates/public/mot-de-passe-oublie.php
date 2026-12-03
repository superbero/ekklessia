<?php
// Mot de passe oublié : le formulaire, puis toujours le même message.
// Variables : $envoye, $email, $erreur, $duree (minutes)
?>
<?php if ($envoye): ?>
  <p class="message message-succes" role="status">Si un compte existe pour <strong><?= e($email) ?></strong>, un email vient de partir avec un lien pour choisir un nouveau mot de passe.</p>
  <p class="aide">Le lien est valable <?= (int) $duree ?> minutes. Pense à regarder dans les courriers indésirables (spams).</p>
<?php else: ?>
  <p class="aide">Tape l'email de ton compte : tu recevras un lien pour choisir un nouveau mot de passe.</p>
  <form method="post" class="formulaire" novalidate>
    <?= champ_csrf() ?>
    <div class="champ<?= $erreur ? ' en-erreur' : '' ?>">
      <label for="email">Email</label>
      <input type="email" id="email" name="email" value="<?= e($email) ?>" autocomplete="email" required autofocus>
      <?php if ($erreur): ?><p class="erreur-champ"><?= e($erreur) ?></p><?php endif; ?>
    </div>
    <button class="bouton bouton-large">Recevoir le lien</button>
  </form>
<?php endif; ?>
<p class="lien-bas"><a href="/connexion">Retour à la connexion</a></p>
