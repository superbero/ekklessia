<?php
// L'aperçu d'un article dans le module, avec les actions possibles.
// Variables : $module, $article, $html, $responsable, $auteur, $modifiable, $admin, $programme,
//             $abonnes (nombre d'abonnés à la newsletter), $envoi (où en est l'envoi, ou null)

$bouton = function (string $action, string $texte, string $classe = 'bouton bouton-petit', string $confirmation = ''): string {
    return '<form method="post"' . ($confirmation ? ' onsubmit="return confirm(' . e(json_encode($confirmation)) . ');"' : '') . '>'
        . champ_csrf() . '<input type="hidden" name="action" value="' . e($action) . '">'
        . '<button class="' . e($classe) . '">' . e($texte) . '</button></form>';
};
$etat = $article['etat'];
?>
<p><a class="bouton-lien" href="<?= e(url_module($module['slug'], 'publications')) ?>">‹ Publications</a></p>

<section class="carte carte-etat-article">
  <p><strong><?= e(publications_etat_lisible($article)) ?></strong>
    <?php if ($etat === 'publie' && $article['slug'] && !$programme): ?>
      · <a href="/blog/<?= e($article['slug']) ?>" target="_blank" rel="noopener">voir sur le blog</a>
    <?php elseif ($etat === 'en_attente' && !$responsable): ?>
      · le responsable va le relire.
    <?php endif; ?>
  </p>
  <div class="boutons-article">
    <?php if ($modifiable): ?>
      <a class="bouton bouton-petit bouton-secondaire" href="<?= e(url_module($module['slug'], 'publications', 'ecrire') . '?id=' . (int) $article['id']) ?>">Modifier</a>
    <?php endif; ?>
    <?php if ($auteur && $etat === 'brouillon'): ?><?= $bouton('envoyer', 'Envoyer au responsable') ?><?php endif; ?>
    <?php if ($responsable && ($etat !== 'publie' || $programme)): ?><?= $bouton('publier', $programme ? 'Publier maintenant' : 'Publier') ?><?php endif; ?>
    <?php if ($responsable && $etat === 'en_attente' && !$auteur): ?><?= $bouton('renvoyer', 'Renvoyer à l\'auteur', 'bouton bouton-petit bouton-secondaire') ?><?php endif; ?>
    <?php if (($responsable || $admin) && $etat === 'publie'): ?>
      <?= $programme
          ? $bouton('retirer', 'Annuler la programmation', 'bouton bouton-petit bouton-secondaire')
          : $bouton('retirer', 'Retirer du blog', 'bouton bouton-petit bouton-secondaire', 'Retirer cet article du blog ? Il ne sera pas effacé.') ?>
    <?php endif; ?>
    <?php if ($modifiable): ?><?= $bouton('supprimer', 'Supprimer', 'bouton-lien bouton-lien-rouge', 'Supprimer définitivement cet article ?') ?><?php endif; ?>
  </div>
  <?php if ($responsable && $article['newsletter_prepare_le'] === null): ?>
    <?php /* Tant que la newsletter de l'article n'est pas partie, on peut changer d'avis */ ?>
    <form method="post" class="case-newsletter">
      <?= champ_csrf() ?>
      <input type="hidden" name="action" value="newsletter">
      <label class="case"><input type="checkbox" name="envoyer" value="1" data-envoi-auto<?= $article['newsletter'] ? ' checked' : '' ?>>
        Envoyer aux abonnés de la newsletter à sa parution (<?= (int) $abonnes ?> abonné<?= $abonnes > 1 ? 's' : '' ?>)</label>
      <noscript><button class="bouton bouton-petit bouton-secondaire">OK</button></noscript>
    </form>
  <?php elseif ($envoi !== null && $article['newsletter']): ?>
    <p class="aide">Newsletter : <?= (int) $envoi['envoyes'] ?> email<?= $envoi['envoyes'] > 1 ? 's' : '' ?> envoyé<?= $envoi['envoyes'] > 1 ? 's' : '' ?> sur <?= (int) $envoi['total'] ?><?= $envoi['echecs'] ? ' · ' . (int) $envoi['echecs'] . ' échec(s)' : '' ?>.</p>
  <?php endif; ?>
  <?php if ($responsable && ($etat !== 'publie' || $programme)): ?>
    <form method="post">
      <?= champ_csrf() ?>
      <?php afficher_brique('programmer', ['article' => $article, 'programme' => $programme, 'dans_formulaire' => false]); ?>
    </form>
  <?php endif; ?>
</section>

<section class="carte">
  <?php afficher_brique('contenu-article', ['article' => $article, 'html' => $html]); ?>
</section>
