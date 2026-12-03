<?php
// Les emails enregistrés (mode « fichier »).
// Variables : $mode, $emails ([nom => email]), $choisi (nom ou null)
?>
<?php if ($mode !== 'fichier'): ?>
  <section class="carte"><p>Les emails partent vraiment (mode « <?= e($mode) ?> » dans config/email.php) : rien n'est enregistré ici.</p></section>
<?php elseif (!$emails): ?>
  <section class="carte"><p class="discret">Aucun email pour l'instant. Ils apparaîtront ici au lieu d'être envoyés (mode « fichier », pour le Mac).</p></section>
<?php else: ?>
  <p class="aide">Sur le Mac, les emails ne partent pas : voici ce que les personnes recevraient (les 50 derniers).</p>
  <section class="carte">
    <ul class="liste">
      <?php foreach ($emails as $nom => $em): ?>
        <li>
          <span class="element-fichier">
            <a href="/emails?voir=<?= e(rawurlencode($nom)) ?>"><?= e($em['sujet']) ?></a>
            <span class="discret">à <?= e($em['a']) ?> · <?= e(date('d/m/Y H:i', strtotime($em['le']))) ?></span>
          </span>
          <?php if ($nom === $choisi): ?><span class="badge badge-valide">affiché</span><?php endif; ?>
        </li>
      <?php endforeach; ?>
    </ul>
  </section>
  <?php if ($choisi !== null): $em = $emails[$choisi]; ?>
    <section class="carte">
      <h2><?= e($em['sujet']) ?></h2>
      <p class="discret">À : <?= e($em['a']) ?></p>
      <?php /* sandbox : l'email s'affiche sans pouvoir exécuter de script ni toucher au site */ ?>
      <iframe class="apercu-email" sandbox srcdoc="<?= e($em['html']) ?>" title="Aperçu de l'email"></iframe>
      <details class="aide-repliee"><summary>Version texte</summary><pre class="texte-email"><?= e($em['texte']) ?></pre></details>
    </section>
  <?php endif; ?>
<?php endif; ?>
