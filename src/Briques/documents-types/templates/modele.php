<?php
// Créer ou modifier un modèle.
// Variables : $module, $modele (null = nouveau), $saisie, $erreurs, $champs (remplis tout seuls), $liste

$erreur = fn(string $c): string => isset($erreurs[$c]) ? '<p class="erreur-champ">' . e($erreurs[$c]) . '</p>' : '';
$classe = fn(string $c): string => isset($erreurs[$c]) ? ' en-erreur' : '';
?>
<p class="fil-dossiers"><a href="<?= e($liste) ?>">Autorisations</a> › <?= $modele === null ? 'Nouveau modèle' : e($modele['titre']) ?></p>

<form method="post" class="carte formulaire" novalidate>
  <?= champ_csrf() ?>
  <input type="hidden" name="action" value="enregistrer">

  <div class="champ<?= $classe('titre') ?>">
    <label for="titre">Titre du document</label>
    <input id="titre" name="titre" value="<?= e($saisie['titre']) ?>" maxlength="<?= DOCUMENTS_TYPES_LONGUEUR_TITRE ?>" placeholder="Ex. Autorisation de sortie">
    <?= $erreur('titre') ?>
  </div>

  <div class="champ<?= $classe('texte') ?>">
    <label for="texte">Texte</label>
    <textarea id="texte" name="texte" rows="12" maxlength="<?= DOCUMENTS_TYPES_LONGUEUR_TEXTE ?>"><?= e($saisie['texte']) ?></textarea>
    <?= $erreur('texte') ?>
  </div>

  <label class="case"><input type="checkbox" name="signature" value="1"<?= $saisie['signature'] ? ' checked' : '' ?>>
    En bas de la page : « Fait à …, le … » et un cadre « Signature du parent »</label>

  <div class="aide-modele">
    <p><strong>Les trous</strong> s'écrivent entre accolades, en minuscules et sans espace (un _ à la place) : <code>{lieu}</code>, <code>{date}</code>, <code>{heure_départ}</code>…
      Ils seront demandés au moment de remplir. Si le nom contient « date » ou « heure », on choisira une date ou une heure.</p>
    <?php if ($champs): ?>
      <p><strong>Remplis tout seuls</strong> pour chaque enfant coché :</p>
      <ul class="liste-trous">
        <?php foreach ($champs as $cle => $libelle): ?>
          <li><code>{<?= e($cle) ?>}</code> <span class="discret"><?= e($libelle) ?></span></li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
    <p><strong>Mise en forme</strong> : une ligne vide sépare deux paragraphes ; <code>**texte**</code> met en gras.</p>
  </div>

  <p class="boutons-article">
    <button class="bouton">Enregistrer</button>
    <a class="bouton-lien" href="<?= e($liste) ?>">Annuler</a>
  </p>
</form>
