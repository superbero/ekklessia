<?php
// Un petit formulaire d'action sur un compte (valider, refuser, admin...).
// Partagé par les pages de la brique pour ne pas écrire le même HTML partout.
// Variables : $membre_id, $action, $texte, et facultatifs : $module_id, $classe, $confirmation
?>
<form method="post"<?php if (!empty($confirmation)): ?> onsubmit="return confirm(<?= e(json_encode($confirmation)) ?>);"<?php endif; ?>>
  <?= champ_csrf() ?>
  <input type="hidden" name="action" value="<?= e($action) ?>">
  <input type="hidden" name="membre_id" value="<?= (int) $membre_id ?>">
  <?php if (!empty($module_id)): ?><input type="hidden" name="module_id" value="<?= (int) $module_id ?>"><?php endif; ?>
  <button class="bouton bouton-petit <?= e($classe ?? '') ?>"><?= e($texte) ?></button>
</form>
