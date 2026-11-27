<?php
// Email « Ton compte est validé », envoyé quand un admin valide une inscription.
// Variables : $prenom, $lien (la page de connexion)
?>
<p style="margin:0 0 14px;">Bonjour <?= e($prenom) ?>,</p>
<p style="margin:0 0 14px;">Bonne nouvelle : ton compte <?= e(APP_NOM) ?> vient d'être validé. Tu peux maintenant te connecter, voir le planning de tes services, le calendrier de l'église et les documents partagés.</p>
<p style="margin:0 0 14px;">Si tu as demandé à rejoindre un service, son responsable va accepter ta demande : elle apparaît dans Mon compte › Mes modules.</p>
<?php afficher('emails/bouton', ['lien' => $lien, 'texte' => 'Me connecter']); ?>
<p style="margin:0;">À bientôt !</p>
