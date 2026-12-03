<?php
// Email « Choisir un nouveau mot de passe ».
// Variables : $prenom, $lien (avec le jeton secret), $duree (en minutes)
?>
<p style="margin:0 0 14px;">Bonjour <?= e($prenom) ?>,</p>
<p style="margin:0 0 14px;">Tu as demandé à changer ton mot de passe <?= e(APP_NOM) ?>. Clique sur le bouton ci-dessous pour en choisir un nouveau.</p>
<?php afficher('emails/bouton', ['lien' => $lien, 'texte' => 'Choisir un nouveau mot de passe']); ?>
<p style="margin:0 0 14px;">Ce lien est valable <?= (int) $duree ?> minutes et ne sert qu'une seule fois.</p>
<p style="margin:0;color:#6b635d;font-size:14px;">Si tu n'as rien demandé, ignore simplement ce message : ton mot de passe ne change pas.</p>
