// =====================================================================
// EKKLESIA — petit JavaScript de l'espace membres.
// Seul rôle pour l'instant : ouvrir et fermer le panneau « Modules »
// sur téléphone. Sur ordinateur, le menu est toujours visible.
// =====================================================================

(function () {
  const menu = document.getElementById('menu');
  const voile = document.querySelector('.voile');
  const boutonOuvrir = document.querySelector('[data-ouvrir-menu]');

  if (!menu || !voile || !boutonOuvrir) {
    return; // page sans menu : rien à faire
  }

  function ouvrir() {
    menu.classList.add('ouvert');
    voile.hidden = false;
    boutonOuvrir.setAttribute('aria-expanded', 'true');
  }

  function fermer() {
    menu.classList.remove('ouvert');
    voile.hidden = true;
    boutonOuvrir.setAttribute('aria-expanded', 'false');
  }

  boutonOuvrir.addEventListener('click', ouvrir);
  document.querySelectorAll('[data-fermer-menu]').forEach(function (el) {
    el.addEventListener('click', fermer);
  });
  // Touche Échap : fermer le panneau
  document.addEventListener('keydown', function (ev) {
    if (ev.key === 'Escape') fermer();
  });
})();

// =====================================================================
// Flèches ▲▼ des listes « .liste-triable » : la ligne monte ou descend
// tout de suite, sans recharger la page. L'ordre est envoyé avec le
// formulaire quand on enregistre (les champs suivent l'ordre des lignes).
// La flèche du haut est grisée sur la première ligne, celle du bas sur
// la dernière, comme dans Setly.
// =====================================================================
(function () {
  function majFleches(liste) {
    const lignes = liste.querySelectorAll(':scope > li');
    lignes.forEach(function (ligne, i) {
      const monter = ligne.querySelector('[data-monter]');
      const descendre = ligne.querySelector('[data-descendre]');
      if (monter) monter.disabled = i === 0;
      if (descendre) descendre.disabled = i === lignes.length - 1;
    });
  }

  document.querySelectorAll('.liste-triable').forEach(function (liste) {
    majFleches(liste);
    liste.addEventListener('click', function (ev) {
      const bouton = ev.target.closest('[data-monter], [data-descendre]');
      if (!bouton) return;
      const ligne = bouton.closest('li');
      if (bouton.hasAttribute('data-monter') && ligne.previousElementSibling) {
        liste.insertBefore(ligne, ligne.previousElementSibling);
      } else if (bouton.hasAttribute('data-descendre') && ligne.nextElementSibling) {
        liste.insertBefore(ligne.nextElementSibling, ligne);
      }
      majFleches(liste);
    });
  });
})();

// =====================================================================
// Boutons « Copier » : [data-copier="#id"] copie le texte du champ visé
// (ex. le message de groupe WhatsApp du Planning), puis le dit sur le bouton.
// =====================================================================
document.querySelectorAll('[data-copier]').forEach(function (bouton) {
  bouton.addEventListener('click', function () {
    const champ = document.querySelector(bouton.dataset.copier);
    if (!champ) return;
    const texteBouton = bouton.textContent;
    const fini = function () {
      bouton.textContent = 'Copié !';
      setTimeout(function () { bouton.textContent = texteBouton; }, 2000);
    };
    if (navigator.clipboard && window.isSecureContext) {
      navigator.clipboard.writeText(champ.value).then(fini);
    } else {
      // Sans HTTPS (ex. en local), l'ancienne méthode : sélectionner puis copier
      champ.select();
      document.execCommand('copy');
      fini();
    }
  });
});

// =====================================================================
// Calendrier, vue Mois : toucher un jour l'ouvre en grand dans une fenêtre,
// pour lire tout ce qui est écrit (la case de la grille est trop petite).
// Le détail du jour est déjà dans la page, caché : on le recopie dans la fenêtre.
// =====================================================================
(function () {
  const fenetre = document.getElementById('fenetre-jour');
  if (!fenetre) return;
  const detail = document.getElementById('fenetre-detail');
  let derniereCase = null;

  function fermer() {
    fenetre.hidden = true;
    detail.innerHTML = '';
    if (derniereCase) derniereCase.focus();   // on revient sur le jour touché (clavier)
  }

  document.querySelectorAll('[data-ouvrir-jour]').forEach(function (caseJour) {
    caseJour.addEventListener('click', function () {
      const source = document.getElementById(caseJour.dataset.ouvrirJour);
      if (!source) return;
      derniereCase = caseJour;
      detail.innerHTML = source.innerHTML;
      fenetre.hidden = false;
      fenetre.querySelector('[data-fermer-jour]').focus();
    });
  });

  fenetre.addEventListener('click', function (ev) {
    // Un clic à côté de la fenêtre, ou sur la croix, la ferme
    if (ev.target === fenetre || ev.target.closest('[data-fermer-jour]')) fermer();
  });
  document.addEventListener('keydown', function (ev) {
    if (ev.key === 'Escape' && !fenetre.hidden) fermer();
  });
})();

// =====================================================================
// Fichiers : dépôt par morceaux de 5 Mo (formulaires [data-depot-morceaux]).
// L'hébergement refuse les envois trop gros d'un seul coup : en petits
// morceaux recollés par le serveur, même un fichier de plusieurs Go passe.
// Sans JavaScript, le formulaire part normalement (pour les petits fichiers).
// =====================================================================
(function () {
  const TAILLE_MORCEAU = 5 * 1024 * 1024;

  function identifiantEnvoi() {
    const octets = new Uint8Array(16);
    crypto.getRandomValues(octets);
    return Array.from(octets, function (o) { return o.toString(16).padStart(2, '0'); }).join('');
  }

  async function envoyerFichier(formulaire, fichier, afficher) {
    const envoi = identifiantEnvoi();
    const total = Math.max(1, Math.ceil(fichier.size / TAILLE_MORCEAU));
    for (let numero = 0; numero < total; numero++) {
      const donnees = new FormData();
      ['jeton_csrf', 'module_id', 'dossier_id'].forEach(function (champ) {
        donnees.append(champ, formulaire.elements[champ].value);
      });
      donnees.append('envoi', envoi);
      donnees.append('numero', numero);
      donnees.append('total', total);
      donnees.append('nom', fichier.name);
      donnees.append('morceau', fichier.slice(numero * TAILLE_MORCEAU, (numero + 1) * TAILLE_MORCEAU), 'morceau');

      const reponse = await fetch(formulaire.action, { method: 'POST', body: donnees, credentials: 'same-origin' });
      let resultat = null;
      try { resultat = await reponse.json(); } catch (e) { /* page d'erreur au lieu de JSON */ }
      if (!resultat || !resultat.ok) {
        throw new Error((resultat && resultat.message) || 'Le serveur a refusé l\'envoi (session expirée ? recharge la page).');
      }
      afficher(fichier.name + ' : ' + Math.round(((numero + 1) / total) * 100) + ' %');
    }
  }

  document.querySelectorAll('form[data-depot-morceaux]').forEach(function (formulaire) {
    formulaire.addEventListener('submit', async function (ev) {
      if (!window.fetch || !window.crypto) return;   // vieux navigateur : envoi classique
      ev.preventDefault();
      const fichiers = Array.from(formulaire.querySelector('input[type="file"]').files);
      if (!fichiers.length) return;

      const bouton = formulaire.querySelector('button');
      const progression = formulaire.querySelector('.progression-depot');
      bouton.disabled = true;
      progression.hidden = false;
      progression.classList.remove('erreur-champ');
      const afficher = function (texte) { progression.textContent = texte; };

      try {
        for (const fichier of fichiers) {
          await envoyerFichier(formulaire, fichier, afficher);
        }
        afficher('Terminé.');
        window.location.reload();
      } catch (erreur) {
        progression.classList.add('erreur-champ');
        afficher(erreur.message);
        bouton.disabled = false;
      }
    });
  });
})();

// =====================================================================
// Publications : barre d'outils au-dessus du texte ([data-barre-texte]).
// Elle pose les marques simples (**gras**, ## intertitre…) que le serveur
// transforme en mise en forme ; l'image est envoyée tout de suite et sa
// marque ![image](12) est écrite là où se trouve le curseur.
// Sans JavaScript, la barre reste cachée et on tape les marques soi-même.
// =====================================================================
(function () {
  document.querySelectorAll('[data-barre-texte]').forEach(function (barre) {
    const zone = document.querySelector(barre.dataset.barreTexte);
    const choixImage = barre.querySelector('input[type="file"]');
    const etat = barre.querySelector('.etat-barre');
    if (!zone) return;
    barre.hidden = false;

    // Remplace la sélection par « avant + sélection + après » et garde la sélection
    function entourer(avant, apres, parDefaut) {
      const debut = zone.selectionStart, fin = zone.selectionEnd;
      const choisi = zone.value.slice(debut, fin) || parDefaut;
      zone.setRangeText(avant + choisi + apres, debut, fin, 'end');
      zone.setSelectionRange(debut + avant.length, debut + avant.length + choisi.length);
      zone.focus();
    }

    // Ajoute un préfixe au début de chaque ligne sélectionnée (intertitre, puces)
    function prefixer(prefixe) {
      const debutLigne = zone.value.lastIndexOf('\n', zone.selectionStart - 1) + 1;
      const fin = zone.selectionEnd;
      const lignes = zone.value.slice(debutLigne, fin).split('\n');
      const texte = lignes.map(function (l) { return l.startsWith(prefixe) ? l : prefixe + l; }).join('\n');
      zone.setRangeText(texte, debutLigne, fin, 'end');
      zone.focus();
    }

    // Écrit un bloc seul sur sa ligne, là où est le curseur
    function insererBloc(texte) {
      const position = zone.selectionStart;
      const avant = position > 0 && zone.value[position - 1] !== '\n' ? '\n\n' : '';
      zone.setRangeText(avant + texte + '\n', position, zone.selectionEnd, 'end');
      zone.focus();
    }

    barre.addEventListener('click', function (ev) {
      const bouton = ev.target.closest('button[data-format]');
      if (!bouton) return;
      switch (bouton.dataset.format) {
        case 'gras': entourer('**', '**', 'texte en gras'); break;
        case 'italique': entourer('*', '*', 'texte en italique'); break;
        case 'titre': prefixer('## '); break;
        case 'liste': prefixer('- '); break;
        case 'lien': {
          const adresse = window.prompt('Adresse du lien (https://…)', 'https://');
          if (adresse && /^https?:\/\/\S+$/.test(adresse)) entourer('[', '](' + adresse + ')', 'texte du lien');
          break;
        }
        case 'image': choixImage.click(); break;
      }
    });

    choixImage.addEventListener('change', async function () {
      const image = choixImage.files[0];
      if (!image) return;
      const formulaire = zone.form;
      const donnees = new FormData();
      donnees.append('jeton_csrf', formulaire.elements.jeton_csrf.value);
      donnees.append('publication_id', barre.dataset.publication);
      donnees.append('image', image);
      etat.textContent = 'Envoi de l\'image…';
      try {
        const reponse = await fetch(barre.dataset.image, { method: 'POST', body: donnees, credentials: 'same-origin' });
        let resultat = null;
        try { resultat = await reponse.json(); } catch (e) { /* page d'erreur au lieu de JSON */ }
        if (!resultat || !resultat.ok) {
          throw new Error((resultat && resultat.message) || 'L\'image n\'a pas pu être envoyée (trop lourde ?).');
        }
        insererBloc('![image](' + resultat.id + ')');
        etat.textContent = 'Image ajoutée : elle apparaîtra à cet endroit dans l\'article.';
      } catch (erreur) {
        etat.textContent = erreur.message;
      }
      choixImage.value = '';
    });
  });
})();

// =====================================================================
// Listes qui s'enregistrent dès qu'on choisit ([data-envoi-auto]) :
// ex. le statut d'une tâche dans Projets. Sans JavaScript, un bouton OK
// (dans <noscript>) fait la même chose.
// =====================================================================
document.querySelectorAll('select[data-envoi-auto], input[data-envoi-auto]').forEach(function (liste) {
  liste.addEventListener('change', function () {
    liste.form.requestSubmit();
  });
});

// =====================================================================
// Appel des enfants : « 8 présents sur 10 », mis à jour à chaque pastille
// touchée ([data-compteur-appel] dans le même formulaire).
// =====================================================================
document.querySelectorAll('[data-compteur-appel]').forEach(function (compteur) {
  const cases = compteur.closest('form').querySelectorAll('input[name="presents[]"]');
  function compter() {
    const presents = Array.prototype.filter.call(cases, function (c) { return c.checked; }).length;
    compteur.textContent = presents + ' présent' + (presents > 1 ? 's' : '') + ' sur ' + cases.length;
  }
  cases.forEach(function (c) { c.addEventListener('change', compter); });
  compter();
});

// =====================================================================
// Menus « ⋯ » (.menu-points) : un seul ouvert à la fois, et ils se ferment
// quand on clique ailleurs ou qu'on appuie sur Échap.
// =====================================================================
(function () {
  const menus = document.querySelectorAll('details.menu-points');
  if (!menus.length) return;
  menus.forEach(function (menu) {
    menu.addEventListener('toggle', function () {
      if (!menu.open) return;
      menus.forEach(function (autre) { if (autre !== menu) autre.open = false; });
    });
  });
  document.addEventListener('click', function (ev) {
    menus.forEach(function (menu) { if (menu.open && !menu.contains(ev.target)) menu.open = false; });
  });
  document.addEventListener('keydown', function (ev) {
    if (ev.key === 'Escape') menus.forEach(function (menu) { menu.open = false; });
  });
})();

// =====================================================================
// « Tout le groupe » ([data-tout-cocher]) : coche ou décoche toutes les cases
// du même <fieldset> (ex. les enfants d'un groupe dans Documents types).
// =====================================================================
document.querySelectorAll('input[data-tout-cocher]').forEach(function (tout) {
  const groupe = tout.closest('fieldset');
  if (!groupe) return;
  const cases = groupe.querySelectorAll('input[type="checkbox"]:not([data-tout-cocher])');
  tout.addEventListener('change', function () {
    cases.forEach(function (c) { c.checked = tout.checked; });
  });
});
