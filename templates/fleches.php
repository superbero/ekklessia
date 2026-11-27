<?php
// Flèches ▲▼ pour ranger une ligne dans une liste « .liste-triable », SANS
// recharger la page : la ligne se déplace tout de suite (ekklesia.js), et
// l'ordre est envoyé avec le reste du formulaire quand on enregistre.
// Sert quand la ligne contient aussi des cases à cocher pas encore enregistrées.
?>
<span class="fleches">
  <button type="button" class="fleche" data-monter aria-label="Monter">▲</button>
  <button type="button" class="fleche" data-descendre aria-label="Descendre">▼</button>
</span>
