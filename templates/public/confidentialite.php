<?php
// ============================================================
// Confidentialité (RGPD) : seulement ce que la loi demande (décision de
// Shirel) : qui est responsable, quelles données et pourquoi, qui les voit,
// combien de temps, où elles sont, les cookies, les droits et la CNIL.
// Ce qui est écrit ici doit rester vrai : si une brique garde une nouvelle
// donnée, ou la garde plus longtemps, mettre cette page à jour.
// Variables : $eglise (config/app.php)
// ============================================================
$email = $eglise['email_donnees'] ?? '';
$lien_email = '<a href="mailto:' . e($email) . '">' . e($email) . '</a>';
?>
<article class="texte-legal">
  <h1>Confidentialité</h1>

  <h2>Responsable</h2>
  <p><?= e($eglise['nom_officiel'] ?? '') ?>, <?= e(($eglise['adresse'] ?? '') . ', ' . ($eglise['code_postal_ville'] ?? '')) ?>.<br> Contact : <?= $lien_email ?>.</p>

  <h2>Données gardées et pourquoi</h2>
  <ul>
    <li><strong>Newsletter</strong> : votre email, pour vous envoyer les nouveaux articles.</li>
    <li><strong>Compte <?= e(APP_NOM) ?></strong> : prénom, nom, email, téléphone, vos services, votre planning et vos indisponibilités, ce que vous déposez ou écrivez. Pour organiser la vie de l'église.</li>
    <li><strong>Enfants</strong>, avec l'accord écrit des parents : identité, date de naissance, groupe, parents et leur téléphone, allergies ou santé si les parents l'indiquent, présences. Pour accueillir l'enfant et assurer sa sécurité.</li>
  </ul>

  <h2>Qui les voit</h2>
  <p>Votre nom : les membres de vos services. Votre email et votre téléphone : les responsables de vos services et les admins. Les enfants : les moniteurs de l'éducation chrétienne, leur responsable et les admins. Vos données ne sont ni vendues ni données à personne.</p>

  <h2>Combien de temps</h2>
  <ul>
    <li>Compte : tant que vous faites partie de l'église (vous pouvez le supprimer dans Mon compte).</li>
    <li>Enfants : tant que l'enfant vient ; appels : 3 ans après l'année scolaire.</li>
    <li>Newsletter : jusqu'à votre désinscription.</li>
    <li>Tentatives de connexion ratées : 1 jour.</li>
  </ul>

  <h2>Où</h2>
  <p>Chez notre hébergeur Infomaniak, en Suisse, pays reconnu par l'Union européenne comme protégeant les données.</p>

  <h2>Cookies</h2>
  <p>Seulement deux, indispensables au site : <strong>ekklesia</strong> (sécurité et connexion, effacé à la fermeture du navigateur) et <strong>ekklesia_souvenir</strong> (« Rester connecté », 30 jours).</p>

  <h2>Vos droits</h2>
  <p>Vous pouvez voir, corriger, effacer vos données ou vous opposer à leur utilisation, en écrivant à <?= $lien_email ?>. En cas de désaccord, vous pouvez saisir la CNIL : <a href="https://www.cnil.fr" target="_blank" rel="noopener">www.cnil.fr</a>.</p>

  <p class="mise-a-jour">Dernière mise à jour : novembre 2026.</p>
</article>
