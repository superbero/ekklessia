<?php
// Section « Prochains rendez-vous » de l'accueil : d'abord les deux rendez-vous
// de chaque semaine, toujours affichés (décision de Shirel), puis les événements
// cochés « Afficher sur le site » dans le Calendrier.
// Variables : $classe, $evenements (prochains événements publics)

$mois_courts = [1 => 'Janv.', 'Févr.', 'Mars', 'Avr.', 'Mai', 'Juin', 'Juil.', 'Août', 'Sept.', 'Oct.', 'Nov.', 'Déc.'];
/** La ligne sous le nom d'un événement : « Samedi 21 novembre · 18 h · Salle des fêtes » */
$quand = function (array $ev): string {
    $texte = ucfirst(date_longue($ev['date_debut']));
    if ($ev['date_fin'] && $ev['date_fin'] !== $ev['date_debut']) {
        $texte = 'Du ' . date_longue($ev['date_debut']) . ' au ' . date_longue($ev['date_fin']);
    }
    if ($ev['heure_debut']) {
        $texte .= ' · ' . heure_courte($ev['heure_debut']) . ($ev['heure_fin'] ? ' – ' . heure_courte($ev['heure_fin']) : '');
    }
    return $texte . ($ev['lieu'] ? ' · ' . $ev['lieu'] : '');
};
// Les rendez-vous de chaque semaine (les mêmes que dans « Horaires », page Vie de l'église)
$chaque_semaine = [
    ['Ven.', 'Rencontre de prière', 'Chaque vendredi · 19h30'],
    ['Dim.', 'Culte', 'Chaque dimanche · 10h · louange, prédication et communion fraternelle'],
    ['Lun.', 'Rencontre des soeurs', 'Chaque 1er vendredi du mois · 19h30']
];
?>
<section id="evenements" class="<?= e($classe) ?>">
  <div class="wrap">
    <p class="eyebrow">À venir</p>
    <h2>Prochains rendez-vous</h2>
    <div class="events">
      <?php foreach ($chaque_semaine as [$jour, $titre, $detail]): ?>
        <div class="ev ev-semaine">
          <div class="date"><b><?= e($jour) ?></b><span>Chaque semaine</span></div>
          <div><h3><?= e($titre) ?></h3><p><?= e($detail) ?></p></div>
        </div>
      <?php endforeach; ?>
      <?php foreach ($evenements as $ev): $date = new DateTimeImmutable($ev['date_debut']); ?>
        <div class="ev">
          <div class="date"><b><?= (int) $date->format('j') ?></b><span><?= e($mois_courts[(int) $date->format('n')]) ?></span></div>
          <div>
            <h3><?= e($ev['titre']) ?></h3>
            <p><?= e($quand($ev)) ?></p>
            <?php if ($ev['description']): ?><p class="ev-description"><?= e($ev['description']) ?></p><?php endif; ?>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>
