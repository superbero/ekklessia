<?php
// Lancer le robot à la main.
// Variables : $comptes_rendus (null tant qu'on n'a pas cliqué)
?>
<section class="carte">
  <p>Le robot fait le travail en arrière-plan, par exemple envoyer la newsletter d'un nouvel article. En ligne, il passe tout seul toutes les 10 minutes. Ici, il ne passe que quand on clique.</p>
  <form method="post">
    <?= champ_csrf() ?>
    <button class="bouton">Lancer le robot</button>
  </form>
  <?php if ($comptes_rendus !== null): ?>
    <h2 class="sous-titre-carte">Compte rendu</h2>
    <?php if (!$comptes_rendus): ?>
      <p class="discret">Rien à faire.</p>
    <?php else: ?>
      <ul class="liste">
        <?php foreach ($comptes_rendus as $brique => $texte): ?>
          <li><span><?= e($texte) ?></span></li>
        <?php endforeach; ?>
      </ul>
      <p class="aide">Sur le Mac, les emails sont dans <a href="/emails">/emails</a>.</p>
    <?php endif; ?>
  <?php endif; ?>
</section>
