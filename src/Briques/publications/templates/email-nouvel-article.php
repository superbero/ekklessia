<?php
// Email d'un nouvel article (newsletter) : le titre, le début, « Lire l'article ».
// Variables : $titre, $date, $extrait, $lien (le lien de désinscription est mis par la mise en page)
?>
<p style="margin:0 0 4px;font-size:13px;color:#6b635d;text-transform:uppercase;letter-spacing:1px;">Nouvel article · <?= e(date_longue($date, true)) ?></p>
<h1 style="margin:0 0 16px;font-size:22px;line-height:1.3;"><?= e($titre) ?></h1>
<p style="margin:0 0 14px;"><?= e($extrait) ?></p>
<?php afficher('emails/bouton', ['lien' => $lien, 'texte' => 'Lire l\'article']); ?>
