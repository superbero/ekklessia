<?php
// Se désinscrire : un bouton à cliquer (voir la page pour le pourquoi).
// Variables : $abonne (ou null si le lien ne vaut plus rien), $jeton
?>
<h1>Se désinscrire</h1>
<?php if ($abonne === null): ?>
  <p>Ce lien ne marche plus : l'adresse est sans doute déjà désinscrite.</p>
  <p class="autres-articles"><a href="/">Retour à l'accueil</a></p>
<?php else: ?>
  <p>Tu ne recevras plus d'email pour les nouveaux articles du blog, et ton adresse (<?= e($abonne['email']) ?>) sera effacée.</p>
  <form method="post">
    <?= champ_csrf() ?>
    <input type="hidden" name="jeton" value="<?= e($jeton) ?>">
    <button class="btn btn-main">Me désinscrire</button>
  </form>
<?php endif; ?>
