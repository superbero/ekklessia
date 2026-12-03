<?php
// Une information légale de config/app.php. Tant qu'elle commence par
// « À compléter », elle s'affiche en couleur, pour ne pas l'oublier avant
// la mise en ligne.
// Variables : $valeur
?>
<?php if (str_starts_with($valeur, 'À compléter')): ?><mark class="a-completer-legal"><?= e($valeur) ?></mark><?php else: ?><?= e($valeur) ?><?php endif; ?>
