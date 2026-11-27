/* =====================================================================
   SITE DE L'ÉGLISE DE RÉVEIL - BEAUVAIS
   script.js : ouverture et fermeture du menu sur téléphone/tablette
   ===================================================================== */

// On récupère le bouton "Menu" grâce à son id dans index.html
const btn = document.getElementById('menu-btn');

// On récupère le menu (la balise <nav>) grâce à son id
const menu = document.getElementById('menu');

// Fonction qui ouvre (open = true) ou ferme (open = false) le menu
function setMenu(open) {
  // On indique l'état du menu sur le bouton (utile pour les lecteurs d'écran)
  btn.setAttribute('aria-expanded', open);

  // On vérifie si l'écran fait moins de 1180px de large (même valeur que dans style.css)
  if (window.matchMedia('(max-width: 1180px)').matches) {
    // Petit écran : on cache le menu s'il est fermé, on l'affiche s'il est ouvert
    menu.hidden = !open;
  } else {
    // Grand écran : le menu est toujours visible
    menu.hidden = false;
  }
}

// Au chargement de la page, le menu est fermé
setMenu(false);

// Quand on clique sur le bouton "Menu"...
btn.addEventListener('click', () => {
  // ...on regarde s'il était ouvert ("true") ou fermé
  const estOuvert = btn.getAttribute('aria-expanded') === 'true';
  // ...et on fait l'inverse (ouvert -> fermé, fermé -> ouvert)
  setMenu(!estOuvert);
});

// Quand on clique dans le menu...
menu.addEventListener('click', (e) => {
  // ...si c'est sur un lien (balise <a>), on referme le menu
  if (e.target.tagName === 'A') {
    setMenu(false);
  }
});

// Quand la taille de la fenêtre change (rotation du téléphone, redimensionnement)...
window.addEventListener('resize', () => {
  // ...on referme le menu pour repartir sur un affichage propre
  setMenu(false);
});
