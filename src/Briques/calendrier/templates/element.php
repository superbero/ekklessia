<?php
// Un élément du calendrier (événement ou culte), affiché en détail.
// Partagé par la liste et le détail d'un jour de la grille.
// Variables : $el (voir calendrier_elements), $admin
?>
<li class="element-calendrier element-<?= e($el['sorte']) ?>">
  <span class="heure-element"><?= e(calendrier_horaire($el)) ?></span>
  <span class="corps-element">
    <strong><?= e($el['titre']) ?></strong>
    <?php if ($el['detail']): ?><br><span class="<?= $el['sorte'] === 'evenement' ? 'discret' : 'je-sers' ?>"><?= e($el['detail']) ?></span><?php endif; ?>
    <?php if ($el['lieu']): ?><br><span class="discret"><?= e($el['lieu']) ?></span><?php endif; ?>
    <?php if ($el['description'] && !$el['suite']): ?><br><span class="description-element"><?= nl2br(e($el['description'])) ?></span><?php endif; ?>
  </span>
  <?php if ($admin && $el['evenement_id'] !== null): ?>
    <a class="bouton-lien" href="/calendrier/evenement?id=<?= (int) $el['evenement_id'] ?>">Modifier</a>
  <?php endif; ?>
</li>
