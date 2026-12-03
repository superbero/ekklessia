<?php
// Mentions légales. Variables : $eglise (config/app.php)
$info = fn(string $cle) => rendre_template(DOSSIER_TEMPLATES . '/public/legal.php', ['valeur' => (string) ($eglise[$cle] ?? 'À compléter')]);
?>
<article class="texte-legal">
  <h1>Mentions légales</h1>

  <h2>Qui publie ce site</h2>
  <p>Le site <?= e(parse_url(APP_URL, PHP_URL_HOST) ?: '') ?> et son espace membres <?= e(APP_NOM) ?> sont publiés par :</p>
  <p><strong><?= e($eglise['nom_officiel'] ?? '') ?></strong><br>
    <?= $info('forme_juridique') ?><br>
    <?= $info('numero') ?><br>
    <?= e(($eglise['adresse'] ?? '') . ', ' . ($eglise['code_postal_ville'] ?? '')) ?><br>
    <a href="mailto:<?= e($eglise['email_donnees'] ?? '') ?>"><?= e($eglise['email_donnees'] ?? '') ?></a></p>
  <p>Directeur ou directrice de la publication : <?= $info('directeur_publication') ?>.</p>

  <h2>Qui héberge ce site</h2>
  <p><strong>Infomaniak Network SA</strong><br>
    Rue Eugène-Marziano 25, 1227 Les Acacias (Genève), Suisse<br>
    <a href="https://www.infomaniak.com" target="_blank" rel="noopener">www.infomaniak.com</a></p>
  <p>Le site et toutes ses données sont stockés chez Infomaniak, en Suisse.</p>

  <h2>Contenus</h2>
  <p>Les textes, photos et logos de ce site appartiennent à <?= e($eglise['nom_dans_une_phrase'] ?? '') ?> ou sont utilisés avec l'accord de leurs auteurs. Merci de nous demander avant de les reprendre.</p>

  <h2>Vos données</h2>
  <p>Ce que nous faisons de vos données, et vos droits, sont expliqués sur la page <a href="/confidentialite">Confidentialité</a>.</p>
</article>
