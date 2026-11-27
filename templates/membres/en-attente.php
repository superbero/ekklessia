<?php
// Compte créé mais pas encore validé par un admin.
// Variables : $membre
?>
<p>Bonjour <?= e($membre['prenom']) ?>, ton compte va être validé par un admin.
   Tu recevras un email quand ce sera fait.</p>
<form method="post" action="/deconnexion">
  <?= champ_csrf() ?>
  <button class="bouton-lien">Se déconnecter</button>
</form>
