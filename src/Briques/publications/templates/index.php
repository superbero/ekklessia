<?php
// Publications du module.
// Variables : $module, $a_publier (responsable), $miens (mes articles pas encore publiés), $programmes, $publies, $responsable

$adresse = fn(array $a, string $page = 'article') => url_module($module['slug'], 'publications', $page) . '?id=' . (int) $a['id'];
$titre = fn(array $a) => $a['titre'] !== '' ? $a['titre'] : 'Sans titre';
?>
<form method="post" class="barre-actions">
  <?= champ_csrf() ?>
  <input type="hidden" name="action" value="nouveau">
  <button class="bouton">+ Nouvel article</button>
</form>

<?php if ($responsable): ?>
  <section class="carte">
    <h2>À publier<?= $a_publier ? ' (' . count($a_publier) . ')' : '' ?></h2>
    <?php if (!$a_publier): ?>
      <p class="discret">Aucun article n'attend.</p>
    <?php else: ?>
      <ul class="liste">
        <?php foreach ($a_publier as $a): ?>
          <li>
            <span class="element-fichier">
              <a href="<?= e($adresse($a)) ?>"><?= e($titre($a)) ?></a>
              <span class="discret"><?= e($a['auteur'] ?? 'Ancien membre') ?> · envoyé le <?= e(date('d/m/Y', strtotime($a['envoye_le']))) ?></span>
            </span>
            <a class="bouton bouton-petit" href="<?= e($adresse($a)) ?>">Relire et publier</a>
          </li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
  </section>
<?php endif; ?>

<?php if ($miens): ?>
  <section class="carte">
    <h2><?= $responsable ? 'Mes brouillons' : 'Mes articles' ?></h2>
    <ul class="liste">
      <?php foreach ($miens as $a): ?>
        <li>
          <span class="element-fichier">
            <a href="<?= e($adresse($a, 'ecrire')) ?>"><?= e($titre($a)) ?></a>
            <span class="discret"><?= e(PUBLICATIONS_ETATS[$a['etat']]) ?></span>
          </span>
          <a class="bouton-lien" href="<?= e($adresse($a)) ?>">Aperçu</a>
        </li>
      <?php endforeach; ?>
    </ul>
  </section>
<?php endif; ?>

<?php if ($programmes): ?>
  <section class="carte">
    <h2>Programmés</h2>
    <ul class="liste">
      <?php foreach ($programmes as $a): ?>
        <li>
          <span class="element-fichier">
            <a href="<?= e($adresse($a)) ?>"><?= e($titre($a)) ?></a>
            <span class="discret"><?= e(publications_etat_lisible($a)) ?><?= $a['auteur'] ? ' · ' . e($a['auteur']) : '' ?></span>
          </span>
          <a class="bouton-lien" href="<?= e($adresse($a)) ?>">Aperçu</a>
        </li>
      <?php endforeach; ?>
    </ul>
  </section>
<?php endif; ?>

<section class="carte">
  <h2>Publiés</h2>
  <?php if (!$publies): ?>
    <p class="discret">Aucun article en ligne pour l'instant.</p>
  <?php else: ?>
    <ul class="liste">
      <?php foreach ($publies as $a): ?>
        <li>
          <span class="element-fichier">
            <a href="<?= e($adresse($a)) ?>"><?= e($titre($a)) ?></a>
            <span class="discret"><?= e(date('d/m/Y', strtotime($a['publie_le']))) ?><?= $a['auteur'] ? ' · ' . e($a['auteur']) : '' ?></span>
          </span>
          <a class="bouton-lien" href="/blog/<?= e($a['slug']) ?>" target="_blank" rel="noopener">Voir sur le blog</a>
        </li>
      <?php endforeach; ?>
    </ul>
  <?php endif; ?>
  <p class="aide"><a href="/blog" target="_blank" rel="noopener">Ouvrir le blog</a></p>
</section>
