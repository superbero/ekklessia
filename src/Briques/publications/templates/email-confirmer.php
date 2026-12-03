<?php
// Email « Confirme ton inscription » (newsletter).
// Variables : $lien, $jours
?>
<p style="margin:0 0 14px;">Bonjour,</p>
<p style="margin:0 0 14px;">Tu as demandé à recevoir les nouveaux articles du blog de <?= e(reglage('eglise', [])['nom_dans_une_phrase'] ?? '') ?>. Pour confirmer, clique sur le bouton :</p>
<?php afficher('emails/bouton', ['lien' => $lien, 'texte' => 'Confirmer mon inscription']); ?>
<p style="margin:0;color:#6b635d;font-size:14px;">Si ce n'est pas toi, ignore ce message : sans confirmation, ton adresse sera effacée dans <?= (int) $jours ?> jours.</p>
