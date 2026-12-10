<?php
// Email « Demande d'accès à un service », envoyé lorsqu'une personne demande
// rejoindre un service. Le responsable du service reçoit cet email.
// Variables : $prenom, $nom, $email, $service_nom, $service_slug, $lien_validation
?>
<p style="margin:0 0 14px;">Bonjour <?= e($responsable_prenom . ' ' . $responsable_nom) ?>,</p>
<p style="margin:0 0 14px;">Nouvelle demande d'accès au service :</p>
<p style="margin:0 0 14px;"><strong><?= e($nom) . ' ' . $prenom ?></strong> (<a href="mailto:<?= e($email) ?>"><?= e($email) ?></a>) souhaite rejoindre le service <strong><?= e($service_nom) ?></strong>.</p>
<p style="margin:0 0 14px;">La demande a été déposée le <?= e(date_longue($demande_le)) ?>.</p>
<p style="margin:0 0 14px;">Vous pouvez décider d'accepter ou de refuser cette demande depuis :</p>
<p style="margin:0 0 14px;">
  <a href="<?= e($lien_validation) ?>" style="display:inline-block;padding:8px 16px;border:2px solid #f39150;border-radius:6px;background:#ffffff;color:#a34a12;font-weight:bold;text-decoration:none;">Accéder au tableau de bord admin</a>
</p>
<p style="margin:0 0 16px;">Si vous ne reconnaissez pas cette personne, vous pouvez ignorer la demande : elle expirera après un certain temps.</p>
<p style="margin:0;">Cordialement,<br>
L'équipe d'Ekklesia</p>