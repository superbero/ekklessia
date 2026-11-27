<?php
// Section « Ce que nous croyons » du site public (partagée : voir templates/public/*.php).
// Variables : $classe (fond de la section : « sec » ou « sec alt »)
?>
<?php
// « Ce que nous croyons » : texte fourni par Shirel
$convictions = [
    ['La Bible, Parole de Dieu', 'Nous croyons que la Bible est la Parole inspirée de Dieu. Elle nous révèle son caractère, son plan pour l\'humanité et sa volonté pour nos vies. Elle constitue le fondement de notre foi et guide notre manière de vivre.', '2 Timothée 3:16-17 · Psaume 119:105'],
    ['Dieu et Jésus-Christ', 'Nous croyons en un seul Dieu, Père, Fils et Saint-Esprit. Nous croyons que Jésus-Christ est le Fils de Dieu, qu\'il est mort pour nos péchés, qu\'il est ressuscité et qu\'il est le Seigneur et le Sauveur de tous ceux qui placent leur confiance en lui.', 'Matthieu 28:19 · Jean 3:16 · 1 Corinthiens 15:3-4'],
    ['Le salut par la grâce', 'Nous croyons que le salut est un don de Dieu, reçu par la grâce au moyen de la foi en Jésus-Christ. Nous ne pouvons pas gagner le salut par nos propres mérites : nous sommes appelés à nous tourner vers Dieu, à placer notre confiance en Jésus et à accueillir la vie nouvelle qu\'il nous offre.', 'Éphésiens 2:8-10 · Romains 10:9-10'],
    ['Le Saint-Esprit', 'Nous croyons au Saint-Esprit, qui agit dans le cœur des croyants, les conduit dans la vérité, les aide à grandir spirituellement et les rend capables de servir Dieu et leur prochain.', 'Jean 14:26 · Galates 5:22-23'],
    ['L\'Église, une famille spirituelle', 'Nous croyons que l\'Église est une communauté de personnes réunies autour de Jésus-Christ pour adorer Dieu, étudier sa Parole, prier, s\'encourager mutuellement et servir ensemble. Chacun est appelé à trouver sa place et à contribuer à la vie de la communauté.', 'Actes 2:42-47 · 1 Corinthiens 12:12-27'],
    ['L\'amour du prochain et la mission', 'Nous croyons que notre foi est appelée à se manifester concrètement par l\'amour, la compassion, le pardon et le service. Nous souhaitons partager la bonne nouvelle de Jésus-Christ et témoigner de l\'amour de Dieu auprès de tous, sans distinction.', 'Matthieu 22:37-39 · Matthieu 28:19-20'],
    ['L\'espérance en Jésus-Christ', 'Nous croyons que Jésus-Christ reviendra et que Dieu accomplira pleinement son œuvre. Cette espérance nous encourage à vivre dans la foi, à persévérer dans l\'amour et à servir fidèlement Dieu aujourd\'hui.', 'Jean 14:1-3 · Apocalypse 21:1-4'],
];
?>
<section id="foi" class="<?= e($classe) ?>">
  <div class="wrap">
    <p class="eyebrow">Notre foi · Nos convictions</p>
    <h2>Ce que nous croyons</h2>
    <p class="lead lead-fort">Une foi fondée sur la Parole de Dieu, centrée sur Jésus-Christ.</p>
    <div class="intro-foi">
      <p>Nous croyons que la foi chrétienne est bien plus qu'une tradition ou une religion : c'est une relation vivante avec Dieu, rendue possible par Jésus-Christ.</p>
      <p>Notre foi s'appuie sur la Bible, que nous reconnaissons comme la référence fondamentale pour notre foi, notre enseignement et notre manière de vivre.</p>
      <p>Nous souhaitons être une communauté où chacun peut découvrir l'amour de Dieu, grandir dans sa foi et apprendre à vivre selon les enseignements de Jésus-Christ.</p>
    </div>
    <div class="convictions">
      <?php foreach ($convictions as $n => [$titre, $texte, $references]): ?>
        <div class="conviction">
          <span class="numero"><?= $n + 1 ?></span>
          <h3><?= e($titre) ?></h3>
          <p><?= e($texte) ?></p>
          <p class="references"><?= e($references) ?></p>
        </div>
      <?php endforeach; ?>
    </div>
    <div class="ensemble">
      <h3>Une foi à vivre ensemble</h3>
      <p>Nous ne prétendons pas être parfaits. Nous sommes une communauté en chemin, désireuse de mieux connaître Dieu, de grandir dans sa Parole et de refléter l'amour de Jésus-Christ dans notre quotidien.</p>
      <p>Que vous soyez chrétien depuis longtemps, en recherche spirituelle ou simplement curieux de découvrir la foi chrétienne, vous êtes les bienvenus parmi nous.</p>
      <blockquote>« Ta parole est une lampe à mes pieds, et une lumière sur mon sentier. » <cite>Psaume 119:105</cite></blockquote>
    </div>
  </div>
</section>
