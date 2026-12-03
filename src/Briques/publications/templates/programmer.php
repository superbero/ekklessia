<?php
// « Programmer la publication » : un jour et une heure, replié par défaut.
// Partagé par la page Écrire (dans son formulaire : le texte est enregistré avec)
// et l'aperçu (dans un petit formulaire à lui).
// Variables : $article, $programme (déjà programmé : on propose de changer la date), $dans_formulaire
$valeur = $programme ? date('Y-m-d\TH:i', strtotime($article['publie_le'])) : date('Y-m-d', strtotime('+1 day')) . 'T09:00';
?>
<details class="ajouter-responsable aide-repliee programmer"<?= $programme ? ' open' : '' ?>>
  <summary><?= $programme ? 'Changer la date de publication' : 'Programmer la publication' ?></summary>
  <div class="ligne-programmer">
    <label for="quand-<?= (int) $article['id'] ?>" class="discret">Publier le</label>
    <input type="datetime-local" id="quand-<?= (int) $article['id'] ?>" name="quand" value="<?= e($valeur) ?>"
           min="<?= e(date('Y-m-d\TH:i')) ?>" max="<?= e(date('Y-m-d\TH:i', strtotime('+' . PUBLICATIONS_PROGRAMMATION_MAX_JOURS . ' days'))) ?>">
    <?php if (!$dans_formulaire): ?><input type="hidden" name="action" value="programmer"><?php endif; ?>
    <button class="bouton bouton-petit"<?= $dans_formulaire ? ' name="action" value="programmer"' : '' ?>><?= $programme ? 'Changer la date' : 'Programmer' ?></button>
  </div>
</details>
