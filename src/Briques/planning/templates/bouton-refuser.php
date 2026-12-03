<?php
// Le bouton « Refuser » d'un service, avec sa confirmation (décision du plan :
// éviter les refus par erreur). Partagé par le planning du module et le
// Tableau de bord, pour que les deux se comportent exactement pareil.
// Variables : $culte, $poste (au moins id et nom), $module (au moins nom et slug),
//             $retour (facultatif : page où revenir après le refus)
$question = 'Refuser ton service ' . $poste['nom'] . ' (' . $module['nom'] . '), ' . mb_strtolower(planning_nom_culte($culte)) . ' ?';
?>
<form method="post" action="<?= e(url_module($module['slug'], 'planning')) ?>" class="form-refuser"
      onsubmit="return confirm(<?= e(json_encode($question)) ?>);">
  <?= champ_csrf() ?>
  <input type="hidden" name="action" value="refuser">
  <input type="hidden" name="culte_id" value="<?= (int) $culte['id'] ?>">
  <input type="hidden" name="poste_id" value="<?= (int) $poste['id'] ?>">
  <?php if (!empty($retour)): ?><input type="hidden" name="retour" value="<?= e($retour) ?>"><?php endif; ?>
  <button class="bouton-lien">Refuser</button>
</form>
