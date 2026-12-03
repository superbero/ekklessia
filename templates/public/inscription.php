<?php
// Formulaire d'inscription.
// Variables : $valeurs (champs déjà tapés), $erreurs (par champ),
//             $modules_proposes, $coches (ids des modules cochés)

/** Affiche l'erreur d'un champ s'il y en a une. */
$erreur = fn(string $champ): string => isset($erreurs[$champ])
    ? '<p class="erreur-champ" id="erreur-' . $champ . '">' . e($erreurs[$champ]) . '</p>'
    : '';
?>
<form method="post" class="formulaire" novalidate>
  <?= champ_csrf() ?>

  <?php if ($erreurs): ?>
    <p class="message message-erreur" role="alert">Vérifie les champs en rouge.</p>
  <?php endif; ?>

  <div class="deux-colonnes">
    <div class="champ<?= isset($erreurs['prenom']) ? ' en-erreur' : '' ?>">
      <label for="prenom">Prénom</label>
      <input id="prenom" name="prenom" value="<?= e($valeurs['prenom']) ?>" autocomplete="given-name" maxlength="100" required>
      <?= $erreur('prenom') ?>
    </div>
    <div class="champ<?= isset($erreurs['nom']) ? ' en-erreur' : '' ?>">
      <label for="nom">Nom</label>
      <input id="nom" name="nom" value="<?= e($valeurs['nom']) ?>" autocomplete="family-name" maxlength="100" required>
      <?= $erreur('nom') ?>
    </div>
  </div>

  <div class="champ<?= isset($erreurs['email']) ? ' en-erreur' : '' ?>">
    <label for="email">Email</label>
    <input type="email" id="email" name="email" value="<?= e($valeurs['email']) ?>" autocomplete="email" required>
    <?= $erreur('email') ?>
  </div>

  <div class="champ<?= isset($erreurs['telephone']) ? ' en-erreur' : '' ?>">
    <label for="telephone">Téléphone</label>
    <input type="tel" id="telephone" name="telephone" value="<?= e($valeurs['telephone']) ?>" autocomplete="tel" placeholder="06 12 34 56 78" required>
    <p class="aide">Pour recevoir ton planning par WhatsApp.</p>
    <?= $erreur('telephone') ?>
  </div>

  <div class="champ<?= isset($erreurs['mot_de_passe']) ? ' en-erreur' : '' ?>">
    <label for="mot_de_passe">Mot de passe</label>
    <input type="password" id="mot_de_passe" name="mot_de_passe" autocomplete="new-password" required>
    <p class="aide">8 caractères minimum, avec une minuscule, une majuscule, un chiffre et un symbole.</p>
    <?= $erreur('mot_de_passe') ?>
  </div>

  <div class="champ<?= isset($erreurs['confirmation']) ? ' en-erreur' : '' ?>">
    <label for="confirmation">Confirme le mot de passe</label>
    <input type="password" id="confirmation" name="confirmation" autocomplete="new-password" required>
    <?= $erreur('confirmation') ?>
  </div>

  <?php if ($modules_proposes): ?>
    <fieldset class="champ">
      <legend>Modules que tu veux rejoindre</legend>
      <p class="aide">Pour un service, le responsable devra accepter ta demande.</p>
      <?php foreach ($modules_proposes as $module): ?>
        <label class="case">
          <input type="checkbox" name="modules[]" value="<?= (int) $module['id'] ?>"<?= in_array($module['id'], $coches, true) ? ' checked' : '' ?>>
          <?= e($module['nom']) ?>
          <span class="discret"><?= $module['type'] === 'groupe' ? '· groupe' : '· service' ?></span>
        </label>
      <?php endforeach; ?>
    </fieldset>
  <?php endif; ?>

  <!-- Piège à robots : invisible pour un humain, ne pas remplir -->
  <div class="piege" aria-hidden="true">
    <label for="site_web">Site web</label>
    <input id="site_web" name="site_web" tabindex="-1" autocomplete="off">
  </div>

  <p class="aide">Tes informations servent seulement à la vie de l'église : elles ne sont visibles que par les personnes qui en ont besoin. <a href="/confidentialite" target="_blank" rel="noopener">En savoir plus</a></p>
  <button class="bouton bouton-large">Créer mon compte</button>
</form>

<p class="lien-bas">Déjà un compte ? <a href="/connexion">Se connecter</a></p>
