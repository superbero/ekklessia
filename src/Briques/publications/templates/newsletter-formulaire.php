<?php
// Le formulaire « Recevoir les nouveaux articles » (accueil et page Blog).
// Variables : $retour (où revenir après l'inscription)
?>
<form method="post" action="/newsletter" class="newsletter">
  <?= champ_csrf() ?>
  <input type="hidden" name="retour" value="<?= e($retour) ?>">
  <label for="email-newsletter">Recevoir les nouveaux articles par email</label>
  <div class="newsletter-ligne">
    <input type="email" id="email-newsletter" name="email" placeholder="ton@email.fr" autocomplete="email" required>
    <button class="btn btn-main">Je m'inscris</button>
  </div>
  <?php /* Piège à robots : caché aux humains */ ?>
  <input type="text" name="site_web" class="piege" tabindex="-1" autocomplete="off" aria-hidden="true">
  <p class="newsletter-aide">Ton adresse sert seulement à t'envoyer les nouveaux articles. Désinscription en un clic dans chaque email. <a href="/confidentialite">Confidentialité</a></p>
</form>
