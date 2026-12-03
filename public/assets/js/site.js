/* =====================================================================
   SITE PUBLIC DE L'ÉGLISE : site.js (repris de l'ancien site)
   Ouverture et fermeture du menu sur téléphone/tablette
   ===================================================================== */

// On récupère le bouton "Menu" grâce à son id (templates/page-publique.php)
const btn = document.getElementById('menu-btn');
// (Seulement sur les pages qui ont ce menu : le site public)
if (btn) {

  // On récupère le menu (la balise <nav>) grâce à son id
  const menu = document.getElementById('menu');

  // Fonction qui ouvre (open = true) ou ferme (open = false) le menu
  function setMenu(open) {
    // On indique l'état du menu sur le bouton (utile pour les lecteurs d'écran)
    btn.setAttribute('aria-expanded', open);

    // On vérifie si l'écran fait moins de 900px de large (même valeur que dans site.css)
    if (window.matchMedia('(max-width: 900px)').matches) {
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
}
