<?php
// Créer ou modifier un événement (admins).
// Variables : $evenement (null pour un nouveau), $saisie, $erreurs
$erreur = fn(string $champ): string => isset($erreurs[$champ]) ? '<p class="erreur-champ">' . e($erreurs[$champ]) . '</p>' : '';
$classe = fn(string $champ): string => isset($erreurs[$champ]) ? ' en-erreur' : '';
$valeur = fn(string $champ): string => substr((string) ($saisie[$champ] ?? ''), 0, $champ === 'heure_debut' || $champ === 'heure_fin' ? 5 : null);
?>
<p><a href="/calendrier">← Calendrier</a></p>

<section class="carte">
  <form method="post" class="formulaire" novalidate>
    <?= champ_csrf() ?>
    <input type="hidden" name="action" value="enregistrer">

    <div class="champ<?= $classe('titre') ?>">
      <label for="titre">Quoi ? (1 ou 2 lignes)</label>
      <input id="titre" name="titre" value="<?= e($valeur('titre')) ?>" maxlength="<?= CALENDRIER_LONGUEUR_TITRE ?>" placeholder="Ex : Soirée de prière pour les familles">
      <?= $erreur('titre') ?>
    </div>

    <div class="deux-colonnes">
      <div class="champ<?= $classe('date_debut') ?>">
        <label for="date_debut">Date</label>
        <input type="date" id="date_debut" name="date_debut" value="<?= e($valeur('date_debut')) ?>">
        <?= $erreur('date_debut') ?>
      </div>
      <div class="champ<?= $classe('date_fin') ?>">
        <label for="date_fin">Jusqu'au (facultatif)</label>
        <input type="date" id="date_fin" name="date_fin" value="<?= e($valeur('date_fin')) ?>">
        <?= $erreur('date_fin') ?>
      </div>
    </div>

    <div class="deux-colonnes">
      <div class="champ<?= $classe('heures') ?>">
        <label for="heure_debut">Début (facultatif)</label>
        <input type="time" id="heure_debut" name="heure_debut" value="<?= e($valeur('heure_debut')) ?>">
      </div>
      <div class="champ<?= $classe('heures') ?>">
        <label for="heure_fin">Fin (facultatif)</label>
        <input type="time" id="heure_fin" name="heure_fin" value="<?= e($valeur('heure_fin')) ?>">
      </div>
    </div>
    <?= $erreur('heures') ?>
    <p class="aide">Sans heure, l'événement dure toute la journée.</p>

    <div class="champ<?= $classe('lieu') ?>">
      <label for="lieu">Ailleurs qu'à l'église ? (facultatif)</label>
      <input id="lieu" name="lieu" value="<?= e($valeur('lieu')) ?>" maxlength="<?= CALENDRIER_LONGUEUR_LIEU ?>" placeholder="Laisser vide si c'est à l'église">
      <?= $erreur('lieu') ?>
    </div>

    <div class="champ<?= $classe('description') ?>">
      <label for="description">Description (facultatif)</label>
      <textarea id="description" name="description" rows="4" maxlength="<?= CALENDRIER_LONGUEUR_DESCRIPTION ?>"><?= e($valeur('description')) ?></textarea>
      <?= $erreur('description') ?>
    </div>

    <label class="case">
      <input type="checkbox" name="public" value="1" <?= !empty($saisie['public']) ? 'checked' : '' ?>>
      Afficher sur le site Église de Réveil
    </label>

    <label class="case">
      <input type="checkbox" name="habituel" value="1" <?= !empty($saisie['habituel']) ? 'checked' : '' ?>>
      Événement habituel (réunion de prière, culte…) : peut être masqué dans la liste
    </label>

    <button class="bouton"><?= $evenement ? 'Enregistrer' : 'Ajouter au calendrier' ?></button>
  </form>
</section>

<?php if ($evenement): ?>
  <section class="carte carte-danger">
    <form method="post" onsubmit="return confirm(<?= e(json_encode('Supprimer « ' . $evenement['titre'] . ' » du calendrier ?')) ?>);">
      <?= champ_csrf() ?>
      <input type="hidden" name="action" value="supprimer">
      <button class="bouton bouton-danger">Supprimer l'événement</button>
    </form>
  </section>
<?php endif; ?>
