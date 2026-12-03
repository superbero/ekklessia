<?php
// Mon compte : quatre formulaires.
// Variables : $membre, $erreurs (par formulaire puis par champ), $saisie, $nouvel_email,
//             $est_admin, $responsable_de (noms des services dont on est responsable)

/** Message d'erreur d'un champ d'un formulaire, s'il y en a un. */
$erreur = fn(string $form, string $champ): string => isset($erreurs[$form][$champ])
    ? '<p class="erreur-champ">' . e($erreurs[$form][$champ]) . '</p>'
    : '';
/** Classe CSS « en-erreur » pour encadrer le champ en rouge. */
$classe = fn(string $form, string $champ): string => isset($erreurs[$form][$champ]) ? ' en-erreur' : '';

afficher('membres/onglets-compte', ['membre' => membre_connecte()]);
?>

<?php if ($est_admin || $responsable_de): ?>
  <p class="mes-roles">
    <?php if ($est_admin): ?><span class="badge badge-role">Admin</span><?php endif; ?>
    <?php foreach ($responsable_de as $nom_service): ?>
      <span class="badge badge-role">Responsable <?= e($nom_service) ?></span>
    <?php endforeach; ?>
  </p>
<?php endif; ?>

<section class="carte">
  <h2>Mes informations</h2>
  <form method="post" class="formulaire" novalidate>
    <?= champ_csrf() ?>
    <input type="hidden" name="action" value="infos">
    <div class="deux-colonnes">
      <div class="champ<?= $classe('infos', 'prenom') ?>">
        <label for="prenom">Prénom</label>
        <input id="prenom" name="prenom" value="<?= e($saisie['prenom']) ?>" autocomplete="given-name" maxlength="100">
        <?= $erreur('infos', 'prenom') ?>
      </div>
      <div class="champ<?= $classe('infos', 'nom') ?>">
        <label for="nom">Nom</label>
        <input id="nom" name="nom" value="<?= e($saisie['nom']) ?>" autocomplete="family-name" maxlength="100">
        <?= $erreur('infos', 'nom') ?>
      </div>
    </div>
    <div class="champ<?= $classe('infos', 'telephone') ?>">
      <label for="telephone">Téléphone</label>
      <input type="tel" id="telephone" name="telephone" value="<?= e($saisie['telephone']) ?>" autocomplete="tel">
      <?= $erreur('infos', 'telephone') ?>
    </div>
    <button class="bouton">Enregistrer</button>
  </form>
</section>

<section class="carte">
  <h2>Email</h2>
  <p class="discret">Actuel : <?= e($membre['email']) ?></p>
  <form method="post" class="formulaire" novalidate>
    <?= champ_csrf() ?>
    <input type="hidden" name="action" value="email">
    <div class="champ<?= $classe('email', 'nouvel_email') ?>">
      <label for="nouvel_email">Nouvel email</label>
      <input type="email" id="nouvel_email" name="nouvel_email" value="<?= e($nouvel_email) ?>" autocomplete="email">
      <?= $erreur('email', 'nouvel_email') ?>
    </div>
    <div class="champ<?= $classe('email', 'mot_de_passe_actuel') ?>">
      <label for="mdp_email">Mot de passe actuel</label>
      <input type="password" id="mdp_email" name="mot_de_passe_actuel" autocomplete="current-password">
      <?= $erreur('email', 'mot_de_passe_actuel') ?>
    </div>
    <button class="bouton">Changer d'email</button>
  </form>
</section>

<section class="carte">
  <h2>Mot de passe</h2>
  <form method="post" class="formulaire" novalidate>
    <?= champ_csrf() ?>
    <input type="hidden" name="action" value="mot_de_passe">
    <div class="champ<?= $classe('mot_de_passe', 'mot_de_passe_actuel') ?>">
      <label for="mdp_actuel">Mot de passe actuel</label>
      <input type="password" id="mdp_actuel" name="mot_de_passe_actuel" autocomplete="current-password">
      <?= $erreur('mot_de_passe', 'mot_de_passe_actuel') ?>
    </div>
    <div class="champ<?= $classe('mot_de_passe', 'nouveau') ?>">
      <label for="nouveau">Nouveau mot de passe</label>
      <input type="password" id="nouveau" name="nouveau" autocomplete="new-password">
      <p class="aide">8 caractères minimum, avec une minuscule, une majuscule, un chiffre et un symbole.</p>
      <?= $erreur('mot_de_passe', 'nouveau') ?>
    </div>
    <div class="champ<?= $classe('mot_de_passe', 'confirmation') ?>">
      <label for="confirmation">Confirme le nouveau mot de passe</label>
      <input type="password" id="confirmation" name="confirmation" autocomplete="new-password">
      <?= $erreur('mot_de_passe', 'confirmation') ?>
    </div>
    <button class="bouton">Changer de mot de passe</button>
  </form>
</section>

<section class="carte carte-danger">
  <h2>Supprimer mon compte</h2>
  <p>Ton compte et toutes tes données seront effacés définitivement.</p>
  <?= $erreur('supprimer', 'general') ?>
  <form method="post" class="formulaire" novalidate>
    <?= champ_csrf() ?>
    <input type="hidden" name="action" value="supprimer">
    <div class="champ<?= $classe('supprimer', 'mot_de_passe_actuel') ?>">
      <label for="mdp_suppr">Mot de passe actuel</label>
      <input type="password" id="mdp_suppr" name="mot_de_passe_actuel" autocomplete="current-password">
      <?= $erreur('supprimer', 'mot_de_passe_actuel') ?>
    </div>
    <label class="case<?= $classe('supprimer', 'confirmer') ?>">
      <input type="checkbox" name="confirmer" value="1">
      Je comprends que c'est définitif
    </label>
    <?= $erreur('supprimer', 'confirmer') ?>
    <button class="bouton bouton-danger">Supprimer mon compte</button>
  </form>
</section>
