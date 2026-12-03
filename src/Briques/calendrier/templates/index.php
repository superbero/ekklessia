<?php
// Le calendrier : vue Mois (grille) ou Liste, au choix.
// Variables : $vue, $mois, $debut_grille, $fin_grille, $elements (date => [éléments]),
//             $aujourdhui, $masquer (Liste : événements habituels masqués), $admin, $adresse

static $noms_mois = [1 => 'janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'];
$titre_mois = ucfirst($noms_mois[(int) $mois->format('n')]) . ' ' . $mois->format('Y');
$avec_majuscule = fn(string $texte) => mb_strtoupper(mb_substr($texte, 0, 1)) . mb_substr($texte, 1);
?>
<div class="barre-calendrier">
  <nav class="sous-onglets" aria-label="Affichage">
    <a href="/calendrier?vue=mois"<?= $vue === 'mois' ? ' class="actif" aria-current="page"' : '' ?>>Mois</a>
    <a href="/calendrier?vue=liste"<?= $vue === 'liste' ? ' class="actif" aria-current="page"' : '' ?>>Liste</a>
  </nav>
  <?php if ($admin): ?>
    <a class="bouton bouton-petit" href="/calendrier/evenement">+ Ajouter un événement</a>
  <?php endif; ?>
</div>

<?php if ($vue === 'mois'): ?>
  <section class="carte carte-mois">
    <div class="navigation-mois">
      <a class="bouton bouton-petit bouton-secondaire" href="/calendrier?mois=<?= e($mois->modify('-1 month')->format('Y-m')) ?>" aria-label="Mois précédent">‹</a>
      <h2><?= e($titre_mois) ?></h2>
      <a class="bouton bouton-petit bouton-secondaire" href="/calendrier?mois=<?= e($mois->modify('+1 month')->format('Y-m')) ?>" aria-label="Mois suivant">›</a>
      <a class="bouton-lien" href="/calendrier?mois=<?= e(substr($aujourdhui, 0, 7)) ?>">Aujourd'hui</a>
    </div>

    <div class="grille-mois" role="grid">
      <?php foreach (['Lun', 'Mar', 'Mer', 'Jeu', 'Ven', 'Sam', 'Dim'] as $nom_jour): ?>
        <div class="nom-jour" role="columnheader"><?= $nom_jour ?></div>
      <?php endforeach; ?>
      <?php for ($jour = $debut_grille; $jour <= $fin_grille; $jour = $jour->modify('+1 day')): ?>
        <?php
          $date = $jour->format('Y-m-d');
          $du_jour = $elements[$date] ?? [];
          $classes = 'case-jour'
              . ($jour->format('m') !== $mois->format('m') ? ' hors-mois' : '')
              . ($date === $aujourdhui ? ' aujourdhui' : '')
              . ($du_jour ? ' occupe' : '');
        ?>
        <?php /* Toucher un jour l'ouvre en grand (ekklesia.js : data-ouvrir-jour) */ ?>
        <button type="button" class="<?= $classes ?>" role="gridcell" data-ouvrir-jour="jour-<?= e($date) ?>">
          <span class="numero-jour"><?= (int) $jour->format('j') ?></span>
          <?php foreach (array_slice($du_jour, 0, 2) as $el): ?>
            <span class="pastille-element pastille-<?= e($el['sorte']) ?><?= $el['pour_moi'] && $el['sorte'] !== 'evenement' ? ' pastille-moi' : '' ?>"><?= e($el['titre']) ?></span>
          <?php endforeach; ?>
          <?php if (count($du_jour) > 2): ?><span class="plus-elements">+<?= count($du_jour) - 2 ?></span><?php endif; ?>
        </button>

        <?php /* Le détail du jour, caché : la fenêtre le montre en grand */ ?>
        <div class="detail-jour" id="jour-<?= e($date) ?>" hidden>
          <h2><?= e($avec_majuscule(date_longue($date, true))) ?></h2>
          <?php if (!$du_jour): ?>
            <p class="discret">Rien de prévu ce jour-là.</p>
          <?php else: ?>
            <ul class="liste liste-calendrier">
              <?php foreach ($du_jour as $el) afficher_brique('element', ['el' => $el, 'admin' => $admin]); ?>
            </ul>
          <?php endif; ?>
          <?php if ($admin): ?>
            <p><a class="bouton bouton-petit bouton-secondaire" href="/calendrier/evenement?date=<?= e($date) ?>">+ Ajouter un événement ce jour-là</a></p>
          <?php endif; ?>
        </div>
      <?php endfor; ?>
    </div>
  </section>

  <div class="fenetre-jour" id="fenetre-jour" role="dialog" aria-modal="true" hidden>
    <div class="fenetre-contenu">
      <button type="button" class="fenetre-fermer" data-fermer-jour aria-label="Fermer"><?= icone('fermer') ?></button>
      <div id="fenetre-detail"></div>
    </div>
  </div>

<?php else: ?>
  <form method="get" class="filtre-liste">
    <input type="hidden" name="masquer" value="0">
    <label class="case">
      <input type="checkbox" name="masquer" value="1" <?= $masquer ? 'checked' : '' ?> onchange="this.form.submit()">
      Masquer les événements habituels (cultes du dimanche, réunions de prière…)
    </label>
    <noscript><button class="bouton bouton-petit bouton-secondaire">Appliquer</button></noscript>
  </form>

  <?php if (!$elements): ?>
    <section class="carte"><p class="discret"><?= $masquer ? 'Rien d\'inhabituel dans les 3 prochains mois.' : 'Rien de prévu dans les 3 prochains mois.' ?></p></section>
  <?php endif; ?>
  <?php $premier_jour = array_key_first($elements); ?>
  <?php foreach ($elements as $date => $du_jour): ?>
    <?php
      // Un événement sur plusieurs jours n'est écrit qu'une fois, le premier jour de la liste
      $du_jour = array_filter($du_jour, fn($el) => !$el['suite'] || $date === $premier_jour);
      if (!$du_jour) continue;
    ?>
    <section class="carte carte-jour<?= $date === $aujourdhui ? ' carte-aujourdhui' : '' ?>">
      <h2><?= e($avec_majuscule(date_longue($date))) ?><?= $date === $aujourdhui ? ' <span class="discret">· aujourd\'hui</span>' : '' ?></h2>
      <ul class="liste liste-calendrier">
        <?php foreach ($du_jour as $el) afficher_brique('element', ['el' => $el, 'admin' => $admin]); ?>
      </ul>
    </section>
  <?php endforeach; ?>
<?php endif; ?>

<section class="carte" id="agenda">
  <h2>Mon agenda</h2>
  <p><a class="bouton" href="<?= e(preg_replace('#^https?://#', 'webcal://', $adresse)) ?>">Ajouter à mon agenda</a></p>
  <details class="ajouter-responsable aide-repliee">
    <summary>Comment l'ajouter à mon agenda ?</summary>
    <p class="aide">Le bouton ci-dessus ajoute ce calendrier à l'agenda de ton téléphone : les événements et les cultes
      où tu sers y apparaîtront tout seuls, et seront mis à jour automatiquement. Cette adresse est personnelle :
      ne la partage pas.</p>
    <p class="sous-titre-carte">Ou copie l'adresse (pour Google Agenda : « Autres agendas › À partir de l'URL »)</p>
    <textarea class="message-groupe" id="adresse-agenda" rows="2" readonly><?= e($adresse) ?></textarea>
    <div class="actions-ligne actions-alerte">
      <button type="button" class="bouton bouton-petit bouton-secondaire" data-copier="#adresse-agenda">Copier l'adresse</button>
      <form method="post" onsubmit="return confirm('Créer une nouvelle adresse ? L\'ancienne ne marchera plus : il faudra ajouter la nouvelle dans ton agenda.');">
        <?= champ_csrf() ?>
        <input type="hidden" name="action" value="changer_jeton">
        <button class="bouton-lien">Changer d'adresse</button>
      </form>
    </div>
  </details>
</section>
