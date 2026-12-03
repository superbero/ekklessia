<?php
// Écrire ou modifier un article.
// Variables : $module, $article, $erreur, $responsable, $auteur, $apercu, $programme
?>
<p><a class="bouton-lien" href="<?= e(url_module($module['slug'], 'publications')) ?>">‹ Publications</a></p>

<section class="carte">
  <?php if ($article['etat'] !== 'brouillon'): ?>
    <p class="aide"><?= e(publications_etat_lisible($article)) ?><?= $article['etat'] === 'publie' && !$programme ? ' : tes changements seront en ligne dès que tu enregistres.' : '.' ?></p>
  <?php endif; ?>
  <?php if ($erreur): ?><p class="message message-erreur" role="alert"><?= e($erreur) ?></p><?php endif; ?>

  <form method="post" class="formulaire formulaire-article">
    <?= champ_csrf() ?>
    <div class="champ">
      <label for="titre">Titre</label>
      <input id="titre" name="titre" value="<?= e($article['titre']) ?>" maxlength="<?= PUBLICATIONS_LONGUEUR_TITRE ?>">
    </div>

    <div class="champ">
    <label for="texte">Texte</label>
    <?php /* data-barre-texte : ekklesia.js pose les marques (**gras**…) et envoie les images */ ?>
    <div class="barre-texte" data-barre-texte="#texte" data-image="<?= e(url_module($module['slug'], 'publications', 'image')) ?>" data-publication="<?= (int) $article['id'] ?>" hidden>
      <button type="button" data-format="gras" title="Gras"><strong>G</strong></button>
      <button type="button" data-format="italique" title="Italique"><em>I</em></button>
      <button type="button" data-format="titre" title="Intertitre">Intertitre</button>
      <button type="button" data-format="liste" title="Liste à puces">• Liste</button>
      <button type="button" data-format="lien" title="Lien">Lien</button>
      <button type="button" data-format="image" title="Image">Image</button>
      <input type="file" accept="image/jpeg,image/png,image/gif,image/webp" hidden>
      <span class="etat-barre discret" aria-live="polite"></span>
    </div>
    <textarea id="texte" name="texte" rows="18" class="texte-article-saisie"><?= e($article['texte']) ?></textarea>
    </div>
    <details class="ajouter-responsable aide-repliee">
      <summary>Comment mettre en forme ?</summary>
      <p class="aide">Sélectionne un mot puis clique sur un bouton. Les signes ajoutés disparaissent dans l'article :
        **gras**, *italique*, « ## » en début de ligne pour un intertitre, « - » pour une puce,
        [texte du lien](https://…). Une ligne vide commence un nouveau paragraphe.
        Clique sur « Aperçu » pour voir le résultat.</p>
    </details>

    <div class="boutons-article">
      <button class="bouton bouton-secondaire" name="action" value="enregistrer">Enregistrer</button>
      <button class="bouton bouton-secondaire" name="action" value="apercu">Aperçu</button>
      <?php if ($responsable && ($article['etat'] !== 'publie' || $programme)): ?>
        <button class="bouton" name="action" value="publier"><?= $programme ? 'Publier maintenant' : 'Publier' ?></button>
      <?php elseif ($auteur && $article['etat'] === 'brouillon'): ?>
        <button class="bouton" name="action" value="envoyer">Envoyer au responsable</button>
      <?php endif; ?>
    </div>
    <?php if ($responsable && ($article['etat'] !== 'publie' || $programme)): ?>
      <?php afficher_brique('programmer', ['article' => $article, 'programme' => $programme, 'dans_formulaire' => true]); ?>
    <?php endif; ?>
  </form>
</section>
