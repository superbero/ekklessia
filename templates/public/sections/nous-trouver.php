<?php
// Section « Nous trouver » du site public (partagée : voir templates/public/*.php).
// Variables : $classe (fond de la section : « sec » ou « sec alt »)
?>
<section id="venir" class="<?= e($classe) ?>">
  <div class="wrap">
    <h2>Nous trouver</h2>
    <div class="visit">
      <div class="panel">
        <h3>Adresse</h3>
        <p class="addr">30-32 rue Bossuet<br>60000 Beauvais</p>
        <p class="lead">Oise, France</p>
        <a class="btn btn-main" href="https://www.google.com/maps/search/?api=1&amp;query=30+rue+Bossuet+60000+Beauvais" target="_blank" rel="noopener">Ouvrir dans Google Maps</a>
      </div>
      <div class="panel">
        <h3>Contact</h3>
        <dl class="contact-list">
          <dt>E-mail</dt><dd><a href="mailto:eglisereveilbeauvais@gmail.com">eglisereveilbeauvais@gmail.com</a></dd>
        </dl>
        <div class="socials">
          <a href="https://www.instagram.com/eglisedereveil/" target="_blank" rel="noopener">Instagram · @eglisedereveil</a>
          <a href="https://www.facebook.com/share/1MBtNjvK6z/" target="_blank" rel="noopener">Facebook · Eglise de Réveil Beauvais</a>
        </div>
      </div>
    </div>
  </div>
</section>
