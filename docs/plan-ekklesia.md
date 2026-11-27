# Ekklesia — plan complet de la plateforme

Export du 8 novembre 2026 · Shirel Desmelliers

## Vue d'ensemble

eglisedereveil.fr réunit deux côtés sous le même domaine : le site public pour les visiteurs, et Ekklesia, l'espace membres, accessible après connexion.

Ekklesia s'organise en modules. Un module = un service ou un groupe de l'église, avec son propre nom et son propre contenu : Setly est le module de la Louange, Publications est une fonctionnalité du module Média. À côté, des fonctionnalités communes servent à tout le monde : Tableau de bord, Calendrier, Fichiers, Mon compte.

Deux sortes de modules :

- Services (Louange/Setly, Accueil, Éducation chrétienne, Média, Coordination) : il faut l'accord du responsable pour les rejoindre
- Groupes (Jeunes, Sœurs, Frères ; en attente : contenu et organisation à définir) : on les rejoint librement

Inscription :

1. La personne crée son compte et coche les modules qu'elle veut rejoindre
2. L'admin vérifie qu'elle est bien membre de l'église et valide le compte
3. Les groupes cochés sont rejoints automatiquement
4. Pour chaque service coché, une demande part au responsable, qui accepte ou refuse

Un membre peut rejoindre d'autres modules plus tard, avec les mêmes règles. Les dossiers de Fichiers suivent les modules : le dossier « Église de Réveil » peut contenir des fichiers visibles par tous, et un sous-dossier par module, visible seulement par ses membres. Un admin voit tout.

Tout est décidé sauf ce qui porte une mention : « à décider », « à définir », « proposé » (suggestion à valider) ou « plus tard ». Ces points sont aussi tous regroupés dans « Questions ouvertes », en fin de document.

| Profil | Ce qu'il voit | Ce qu'il peut faire |
| --- | --- | --- |
| Visiteur | Site public, blog | Lire, s'inscrire |
| Compte en attente | Un message « en attente de validation » | Rien d'autre tant qu'un admin n'a pas validé |
| Membre | Fonctionnalités communes + les modules qu'il a rejoints | Rejoindre d'autres modules, déclarer ses indisponibilités |
| Responsable d'un service | Pareil, plus la gestion de son module | Accepter ou refuser les demandes pour son service, gérer le contenu de son service |
| Admin | Tout | Valider les comptes, créer les modules, nommer les responsables |

À revoir plus tard :

- Validation des comptes : on la garde pour l'instant, mais valider 100 comptes un par un sera lourd. Trouver un autre moyen (à décider).
- Responsables de service : peut-être les passer admin aussi (à décider).
- Idée : un groupe « Responsables » avec tous les responsables et admins d'Ekklesia, pour échanger si besoin.

Volume prévu : environ 100 comptes.

## Site public

Le site public reprend la page existante de l'église et y ajoute le blog, les événements et l'entrée vers Ekklesia. Aucune page ne demande de compte.

| Page | Contenu |
| --- | --- |
| Accueil | Page actuelle de l'église (présentation, horaires, adresse), bouton « Accéder à Ekklesia » |
| Verset du jour | Un verset tiré d'un fichier de versets fourni par l'église (fichier à fournir) |
| Blog | Articles publiés depuis la brique Publications du module Média |
| Événements | Événements cochés « Afficher sur le site Église de Réveil » dans le Calendrier par un admin, publiés sans toucher au code. Date et court texte (1 ou 2 lignes) obligatoires, sinon l'événement n'est pas créé |
| Connexion | Email, mot de passe, « rester connecté », lien mot de passe oublié |
| Inscription | Création de compte (téléphone obligatoire) et choix des modules à rejoindre, puis le message « Ton compte va être validé par un admin. Tu recevras un email quand ce sera fait. » |
| Mot de passe oublié | Lien de réinitialisation envoyé par email |
| Newsletter | Inscription ouverte à tous pour recevoir les articles du blog par email (plus tard) |

Décisions de l'étape 12 (Shirel) :
- Le site reprend l'ancienne page de l'église (rangée dans `docs/ancien-site/`) : même allure, nouvel orange, boutons blancs à bordure orange, polices hébergées chez nous, feuille de style à part (`site.css`). Elle est découpée en plusieurs pages (décision de Shirel) :
  - **Accueil** (`/`) : logo et verset du jour ; « Prochains rendez-vous » avec d'abord « Chaque vendredi · 19h30 — Rencontre de prière » et « Chaque dimanche · 10h — Culte » (toujours affichés), puis les événements publics ; le dernier article du blog ; « Nous trouver »
  - **Qui sommes-nous** (`/qui-sommes-nous`) : Ce que nous croyons, Notre histoire (cachée tant qu'elle n'est pas écrite), L'équipe pastorale
  - **Vie de l'église** (`/vie-de-l-eglise`) : Horaires, Activités, Enfants, Baptême
  - **Blog** (`/blog`)
  - Sur toutes les pages : le menu (Accueil, Qui sommes-nous, Vie de l'église, Blog, Accéder à Ekklesia), le bandeau « Soutenir l'église » (dons) et, dans le pied de page, l'adresse, l'email et les réseaux sociaux
- « Ce que nous croyons » : une liste démarquée par de fins traits, pas des cartes ; « Une foi à vivre ensemble » garde son encadré
- Les textes (horaires, activités, équipe, groupes d'enfants…) restent écrits dans le code ; on pourra en rendre certains modifiables plus tard
- « Notre histoire » et les numéros de téléphone sont cachés tant qu'ils ne sont pas écrits. « Ce que nous croyons » est rempli avec le texte fourni par Shirel
- Verset du jour : un verset différent chaque jour, tiré de `config/versets.txt` (286 versets fournis par Shirel, une ligne « Référence | texte » chacun)
- Sur l'accueil : le dernier article du blog, puis un lien gris souligné « Voir les autres articles »
- Tant qu'aucun article n'est publié, le blog est caché : pas de « Blog » dans le menu, et `/blog` renvoie vers l'accueil. Il apparaît tout seul au premier article publié
- Les événements publics du Calendrier (à venir) s'affichent tout seuls, après les deux rendez-vous de chaque semaine
- Le blog prend le même en-tête et le même pied de page. En haut à droite : « Accéder à Ekklesia » (ou « Mon espace » si on est connecté)
- Le site reste invisible pour Google jusqu'à la mise en ligne officielle : réglage `site_public.visible_sur_google` dans `config/app.php`

## Noyau (commun à tout le site)

Le noyau est la partie que tous les modules utilisent : comptes, connexion, droits, habillage. Il est écrit une seule fois et réutilisable dans d'autres projets.

### Comptes et connexion

- Inscription : le compte est créé « en attente » ; un admin le valide avant tout accès
- Téléphone obligatoire, nécessaire pour les messages WhatsApp du planning ; enregistré au format international (+33…) quelle que soit la façon de le taper
- Mot de passe : 8 caractères minimum, avec au moins une minuscule, une majuscule, un chiffre et un symbole
- Inscription protégée des robots par un champ invisible (pas de captcha)
- Connexion par email et mot de passe ; message d'erreur unique (« Email ou mot de passe incorrect ») ; après 5 échecs, l'email est bloqué 15 minutes
- Rester connecté 30 jours, méthode sélecteur + jeton, jeton renouvelé à chaque visite ; case cochée par défaut
- Déconnexion : bouton toujours disponible ; supprime la session en base et le cookie
- Mot de passe oublié : lien par email, valable 1 heure et une seule fois ; le site ne dit jamais si l'adresse a un compte (toujours le même message) ; 3 demandes par heure au plus pour une même adresse ; le nouveau mot de passe déconnecte les appareils restés connectés
- Mon compte : modifier nom, téléphone, email, mot de passe ; mot de passe redemandé pour email, mot de passe et suppression du compte
- En haut de Mon compte, on voit si on est admin et de quels services on est responsable (demande de Shirel)
- Mes modules (dans Mon compte) : voir ses modules, en rejoindre d'autres, suivre ses demandes en attente ou refusées
- Mes indisponibilités : dans Mon compte, pas dans un module ; déclarées une fois pour tous ses services ; visible seulement si on fait partie d'au moins un service qui utilise le Planning, avec un raccourci sur le Tableau de bord
- Premier admin : Shirel, créé directement dans la base à l'installation, sans validation
- Impossible de supprimer le dernier admin
- Quand quelqu'un quitte l'église, son compte est supprimé avec ses données

### Droits

- Les fonctionnalités communes (Tableau de bord, Calendrier, Fichiers, Mon compte) sont ouvertes à tous les membres validés
- On voit un module seulement si on en fait partie
- Rejoindre un service demande l'accord du responsable ; rejoindre un groupe est libre
- Dans un service, on est membre ou responsable ; les groupes n'ont pas de responsable, les admins s'en occupent
- Les dossiers de Fichiers suivent les modules : on voit le dossier d'un module seulement si on en fait partie
- L'admin a accès à tout. Dans le menu, chacun voit les modules dont il fait partie ; l'admin voit en plus une section « Autres modules » avec tous les autres, en un clic
- Un seul gardien à l'entrée : le noyau vérifie les droits avant d'ouvrir n'importe quelle page, aucune page n'a à le faire elle-même

### Habillage

- Un layout commun : en-tête « Ekklesia », menu, pied de page, pensé téléphone d'abord
- Le menu se construit tout seul avec les modules auxquels le membre a droit
- Couleur d'accent : orange doux #f39150 choisi par Shirel parmi un nuancier (survol #ec7f3a) ; boutons blancs avec écriture et bordure orange (décision de Shirel), bouton « danger » rouge à texte blanc ; liens orange plus soutenu (#a34a12) pour rester lisibles (décision de Shirel). Les couleurs se changent en haut de `ekklesia.css`
- Logo de l'église : à fournir

### Architecture : modules et briques

- Système de briques : une brique = une fonctionnalité codée une seule fois (Membres, Planning, Fichiers, Chants, Publications…), qu'on peut ajouter à n'importe quel module
- Créer un module = lui donner un nom, dire si c'est un service ou un groupe, cocher ses briques ; aucun code à écrire
- Chaque brique n'affiche que les données de son module : le planning de l'Accueil ne montre que les postes de l'Accueil
- Une brique qui n'existe pas encore doit être codée une première fois, puis elle est disponible pour tous les modules
- Une seule page d'entrée (le « gardien ») envoie chaque adresse vers la bonne page après avoir vérifié les droits
- Les données propres à l'église (noms des modules, nom « Ekklesia ») sont séparées du code, pour pouvoir réutiliser le tout ailleurs
- La liste des briques existantes vient du code (un dossier par brique dans `src/Briques/`), pas d'une table : la base ne retient que les briques cochées pour chaque module
- Les membres du module Administration ne sont pas enregistrés : ils sont calculés (admins + responsables d'au moins un service)
- Une brique est entièrement dans son dossier : sa fiche, sa logique, ses pages, son affichage et ses migrations. Le noyau ne connaît aucune brique par son nom
- Les fonctions d'une brique commencent par son code (`planning_…`), pour que deux briques ne se gênent jamais ; chacune reçoit l'id du module et ne touche qu'aux données de ce module
- Les pages communes (Tableau de bord, Calendrier) ne connaissent pas les briques : chaque brique y « branche » ce qu'elle apporte (ex. le Planning branche « Mes prochains services » sur le Tableau de bord)
- Les migrations (noyau et briques) se passent depuis une page réservée aux admins, qui les lance dans l'ordre et retient celles qui sont passées

### Adresses (URL)

- Pages publiques : `/`, `/connexion`, `/inscription`…
- Fonctionnalités communes : `/tableau-de-bord` (l'accueil d'Ekklesia), `/calendrier`, `/fichiers`, `/mon-compte`
- Modules : `/m/{module}/{brique}/{page}`, ex. `/m/media/publications`, `/m/accueil/planning`. Le `/m/` évite qu'un module créé par l'admin porte le même nom qu'une page existante
- « Accueil » désigne uniquement le service Accueil ; la page d'accueil d'Ekklesia s'appelle « Tableau de bord »

### Demandes pour rejoindre un service

- Une demande refusée reste visible pour le membre (« refusée ») ; il peut refaire une demande plus tard

### Technique

- PHP 8.4 sans framework, MySQL via PDO, tout en français
- Envoi des emails (décision de Shirel) : par la boîte `contact@eglisedereveil.fr` d'Infomaniak (serveur d'envoi SMTP d'Infomaniak), pas par Brevo. Expéditeur affiché « Ekklesia · Église de Réveil » ; une réponse arrive dans la boîte contact. Réglages et mot de passe dans `config/email.php` (jamais versionné). Sur le Mac, les emails ne partent pas : ils sont enregistrés et une page réservée aux admins les montre. Un envoi raté est signalé, jamais silencieux
- Étape 13 découpée : 13a (outil d'envoi, mot de passe oublié, email « Ton compte est validé »), 13b (newsletter)
- Changements de base uniquement par migrations numérotées, sauvegarde avant chaque migration
- Page de diagnostic pour voir les vraies erreurs (déjà écrite)

## Les briques

Chaque brique est codée une fois et ajoutée aux modules qui en ont besoin. Seuls les membres d'un module voient ses briques.

### Membres

- Liste des membres du module : prénom et nom seulement
- Les responsables en tête de liste, avec un badge « Responsable » ; un service peut avoir plusieurs responsables
- Rôle et poste, c'est la même chose (décision de Shirel) : à côté du nom de chacun s'affichent les postes qu'il sait tenir (ex. Louange → chant, piano). Ils se cochent dans Planning › Équipe, par les responsables et les admins ; le membre ne se les donne pas lui-même. Une personne peut en avoir plusieurs
- Services : les responsables gèrent leurs membres (accepter ou refuser les demandes, retirer quelqu'un) ; les admins le peuvent aussi techniquement, mais ce n'est pas leur rôle. Groupes : seuls les admins gèrent les membres
- Pas de bouton « Rejoindre » dans la brique : on rejoint un module depuis Mon compte › Mes modules
- Les demandes en attente pour un service apparaissent aussi dans sa brique Membres, pour ses responsables (en plus d'Administration)
- Retirer quelqu'un d'un module : la personne pourra refaire une demande plus tard, comme après un refus ; ses postes et ses services à venir dans ce module sont effacés. Un responsable ne se retire pas ainsi : un admin doit d'abord lui retirer ce rôle (Administration › Modules)
- Quitter un module soi-même : bouton « Quitter » dans Mon compte › Mes modules ; ses postes et ses services à venir dans ce module sont effacés. Un responsable ne peut pas quitter son service tant qu'il l'est : un admin doit d'abord lui retirer ce rôle
- Dans le module Administration, la brique Membres liste les admins et les responsables (avec leurs services), sans boutons : ces droits se gèrent dans les onglets Tous les comptes et Modules

### Planning

- Une seule table de planning pour tous les modules, côté base de données ; chaque module n'en affiche que sa partie
- Chaque module a son catalogue de postes (Louange : clavier, chant ; Média : son, projection)
- Le responsable affecte les membres de son service à ses postes, l'admin partout
- Pour remplir un poste, les membres qui savent le tenir (cochés dans Planning › Équipe, comme dans Setly) sont proposés en premier, mais tout membre du service reste sélectionnable
- Personne déjà programmée le même jour ou indisponible : avertissement, jamais de blocage. Exemple : « Marie est déjà programmée au Média (son) ce dimanche. » + boutons « Affecter quand même » et « Annuler »
- Dans le module : le planning de l'équipe entière de ce service, par culte
- Sur le Tableau de bord : seulement mes affectations, tous services confondus, ex. « Dimanche 15 novembre — Louange : chantre »
- Vue d'ensemble dans le module Administration (onglet Planning) : pour chacun des 5 prochains cultes, le planning complet de chaque service (la même vue que les membres dans leur module), avec le nombre de postes encore vides ; tous les services pour les admins, ses seuls services pour un responsable ; un clic sur le service ouvre son planning
- Pas de réponse demandée : par défaut, une personne programmée sert. Si elle ne peut pas, elle refuse avec un bouton, sur son Tableau de bord ou dans le module ; le poste redevient vide et le responsable le voit
- Indisponibilités déclarées par jours entiers, un jour ou une période (3 mois maximum d'un coup), dans Mon compte › Mes indisponibilités ; si on est déjà programmé un jour où l'on se déclare indisponible, la page le rappelle avec un bouton Refuser
- Prévenir par WhatsApp, gratuitement : un message individuel par personne (le bouton ouvre WhatsApp sur son numéro, message déjà écrit, comme Setly aujourd'hui) et un message pour le groupe entier à copier-coller
- Un culte = la date sur laquelle chaque service place ses postes ; il est commun à tous les services
- Les postes d'un module sont créés par ses responsables (un nom ; renommer, supprimer)
- Plusieurs personnes peuvent occuper un même poste (ex. 3 au chant)
- Chaque poste du catalogue est attendu à chaque culte ; on peut le marquer « pas besoin ce culte » (ex. pas de guitare ce dimanche) : il ne compte alors pas comme vide
- Organiser un culte (comme dans Setly) : un bloc par poste, les membres du service en pastilles à cocher (ceux qui savent tenir le poste en premier et encadrés ; « indisponible » signalé), « Pas besoin ce culte » sur chaque poste, et un seul bouton « Enregistrer » pour tout le culte
- À l'enregistrement, tout ce qui peut l'être est enregistré ; les personnes indisponibles ou déjà programmées ce jour-là ne sont pas ajoutées tout de suite mais présentées en haut de la page avec le message (« X est déjà programmé(e) dans le service Média (Son) le dimanche… »), et deux boutons : « Valider quand même » ou « Choisir quelqu'un d'autre » (retour au planning, tout le reste déjà enregistré) : on ne refait jamais tout à cause d'une seule personne
- Les cultes du dimanche sont créés automatiquement : le dimanche qui arrive et les 4 suivants, pour préparer un mois à l'avance. Le culte a lieu de 8 h à 12 h 30, mais ne passe dans l'historique qu'à 20 h (un culte qui finit plus tard bascule à sa vraie fin) ; la série avance alors d'une semaine. Horaires et nombre de semaines dans `config/app.php`
- « + Ajouter un culte » (responsables et admins) : un culte spécial (Noël…) ou une soirée louange. Les soirées louange ne peuvent être créées que par les responsables de la Louange et les admins (le service Louange est désigné dans `config/app.php`). Deux cultes ne peuvent pas avoir la même date et la même heure
- Un culte est terminé après son heure de fin. Son planning reste modifiable par les responsables et les admins (corriger après coup, et plus tard l'appel des enfants ou les chants joués) ; les membres ne peuvent plus le refuser. Les derniers cultes passés sont listés en bas du Planning. Seul un admin peut supprimer un culte (il concerne tous les services)
- Après un refus, le poste affiche « X a refusé » jusqu'à ce que le responsable y mette quelqu'un
- Message WhatsApp : texte fixe pour commencer, rendu modifiable plus tard si besoin. En bas de la page « Organiser » : « Prévenir l'équipe », un bouton par personne programmée (WhatsApp s'ouvre sur son numéro avec le message) et le message du groupe avec un bouton « Copier »
- Quelqu'un qui quitte un service est retiré de ses services à venir dans ce service ; l'historique des cultes passés reste

### Fichiers

- Un dossier « Église de Réveil » avec des fichiers visibles par tous les membres, et dedans un sous-dossier par module, visible seulement par ses membres
- Admins partout, et responsables dans le dossier de leur module : supprimer, renommer, déplacer un fichier ou un dossier (avec son contenu) dans un autre dossier du même lieu (petit menu « ⋮ » sur chaque ligne : Renommer, Déplacer, Supprimer ; pas de glisser-déposer : décision de Shirel), créer ou supprimer des dossiers
- Une brique peut fabriquer des fichiers montrés dans le dossier de son module, éventuellement dans un dossier créé pour elle (ex. « Appels » de la brique Enfants). Ce dossier est un vrai dossier : on peut le renommer, le déplacer et y mettre d'autres fichiers, mais pas le supprimer (ni un dossier qui le contient). Les fichiers fabriqués sont à jour à chaque ouverture et ne peuvent être ni supprimés, ni renommés, ni déplacés (décision de Shirel)
- Les autres membres consultent et peuvent déposer des fichiers
- Chaque module (service, groupe, Administration) a son dossier dès sa création : la brique Fichiers est cochée d'office et ne peut pas être décochée (fiche `'toujours' => true`)
- Fichier jusqu'au seuil : déposé librement, visible tout de suite, sans vérification
- Fichier au-dessus du seuil : mis « en attente », invisible pour les autres (seul celui qui l'a déposé le voit, avec la mention « en attente de l'accord d'un admin »), et signalé dans Administration › Fichiers › « À vérifier (n) » jusqu'à ce qu'un admin l'approuve ou le supprime. Seuil : 20 Mo, modifiable dans Administration › Fichiers › Réglages (table `parametres`)
- Les dépôts des admins ne sont jamais mis en attente ni vérifiés
- Aucun fichier n'est refusé pour sa taille, même très gros : il passe simplement en attente. Pour contourner les limites de l'hébergement, le navigateur envoie le fichier en morceaux de 5 Mo, recollés sur le serveur. La seule vraie limite est la place disque de l'hébergement
- Tous les types sont acceptés sauf les programmes et les pages web (`.php`, `.exe`, `.html`, `.js`…), refusés au dépôt
- Les fichiers sont stockés hors de `public/` sous un nom aléatoire, et servis par PHP après vérification des droits : un lien copié ne marche que pour quelqu'un qui a le droit de le voir. Ils ne s'ouvrent que dans le site (images, PDF, sons, vidéos s'affichent dans le navigateur, le reste se télécharge) et chacun peut les télécharger
- Pas de partage avec une personne extérieure à Ekklesia (décision de Shirel : les fichiers restent dans le site)
- Comptabilité et documents sensibles : plus tard. Idée : dans le dossier de l'Administration ou un dossier réservé à 2 ou 3 personnes, jamais dans un dossier de service

### Chants (Setly)

Pas défini maintenant : Setly continue d'évoluer directement sur setlymusic.fr. La brique sera définie au moment de la bascule, à partir de la version à jour de Setly.

### Publications

- Brique réservée au module Média (réglage `service_publications` dans `config/app.php`) : elle ne peut pas être cochée ailleurs
- Écrire un article : un titre et un texte. Pas d'image de couverture ; on peut insérer des images où on veut dans le texte (bouton « Image » : JPEG, PNG, GIF ou WebP, 10 Mo maximum)
- Mise en forme : une barre d'outils faite maison au-dessus du texte (Gras, Italique, Intertitre, Liste, Lien, Image) ; une ligne vide fait un nouveau paragraphe ; bouton « Aperçu ». Shirel ajoutera des outils si besoin
- Trois états : **brouillon** (seul l'auteur le voit), **en attente** (envoyé au responsable, compteur « À publier (n) » dans la brique et sur son Tableau de bord), **publié** (en ligne sur le blog)
- Tous les membres de Média écrivent. **Seul le responsable de Média publie** (décision de Shirel) : un admin qui n'est pas responsable de Média ne publie pas. Le responsable peut aussi renvoyer un article à son auteur (il redevient brouillon)
- Le responsable peut **programmer** la publication (jour et heure, un an à l'avance au plus) : l'article apparaît tout seul sur le blog à ce moment-là. Tant que la date n'est pas arrivée, il peut changer la date, publier tout de suite ou annuler (l'article revient « en attente »). Techniquement, un article programmé est « publié » avec une date future, et le blog ne montre que les articles dont la date est passée : pas de tâche planifiée sur le serveur
- L'auteur modifie ou supprime son article tant qu'il n'est pas publié. Une fois en ligne, seuls le responsable et les admins peuvent le modifier, le retirer du blog (il revient « en attente », sans être effacé) ou le supprimer
- Seuls les articles publiés apparaissent sur le blog public : `/blog` (la liste, avec le début de chaque article) et `/blog/{adresse}` (adresse tirée du titre, fixée à la première publication pour qu'un lien partagé ne casse pas)
- Date de publication et nom de l'auteur sous l'article
- Newsletter = recevoir par email chaque article publié sur le site : tout le monde peut s'inscrire, visiteurs compris (étape 13b, décisions de Shirel) :
  - Inscription sur l'accueil (sous le dernier article) et sur la page Blog : un champ email. Les membres d'Ekklesia s'inscrivent comme les visiteurs
  - Confirmation obligatoire par email (sinon on pourrait inscrire l'adresse de quelqu'un d'autre) ; une inscription pas confirmée sous 7 jours est effacée
  - Désinscription par un lien en bas de chaque email : l'adresse est effacée, rien n'est gardé
  - L'email d'un nouvel article : le titre, le début de l'article et un bouton « Lire l'article »
  - Case « Envoyer aux abonnés », cochée d'office, que le responsable peut décocher avant la parution. Un article programmé part à sa date de parution
  - Les envois se font par paquets, par un robot qui passe toutes les 10 minutes (tâche planifiée d'Infomaniak) ; sur le Mac, un bouton réservé aux admins le lance à la main

### Projets

- Une brique **Projets**, un onglet comme les autres. Pas d'onglet To-do séparé : les tâches vivent dans les projets (décision de Shirel)
- Les projets s'affichent en **blocs**, les uns sous les autres. Un bloc = le titre, des **notes** (texte simple) et sa **to-do**
- Une tâche : le texte, **qui** doit la faire (au choix parmi les membres du module, facultatif), une **date limite** tapée à la main (facultative), un **statut** : Pas commencé, En cours, Fait. Une tâche « Fait » est rayée sur toute la ligne
- Tous les membres du module voient, créent, modifient et suppriment projets et tâches
- Sur chaque bloc, un petit menu « ⋮ » : Renommer, Archiver, Supprimer (même menu « ⋮ » partout dans le site, à la place des anciens liens « Gérer »)
- Un projet terminé s'**archive** : il passe dans « Projets archivés », visible seulement par les admins et les responsables du module ; seuls eux archivent et désarchivent. Les projets en cours s'affichent du plus récent au plus ancien
- Les fichiers d'un projet restent dans la brique Fichiers : on fait un dossier au nom du projet, sans lien entre les deux
- En bas de l'onglet Projets d'un service, une petite ligne « Voir les tâches du responsable {service} », visible par le responsable et par les admins, mène à ses tâches dans Administration
- Exemples : projets de la Coordination, spectacles de Noël et de Pâques de l'Éducation chrétienne

### Enfants

- Liste de tous les enfants inscrits, tous groupes confondus
- Données gardées (décision de Shirel) : prénom, nom, date de naissance, groupe, deux parents (nom et téléphone ; le 2e facultatif), allergies / à savoir, accord des parents (avec sa date)
- Tous les membres du module (les moniteurs) voient tout, coordonnées des parents et allergies comprises (décision de Shirel)
- Tous les membres du module peuvent ajouter un enfant ; seuls le responsable et les admins le modifient ou le suppriment
- Pas d'enfant sans l'accord des parents : la case est obligatoire pour l'enregistrer
- Les groupes sont créés par le responsable ou un admin ; chaque groupe est relié à un poste du Planning (ex. « Moniteur groupe 1 »). Un enfant change de groupe à la main, pendant les vacances d'été
- Appel séparé pour chaque groupe d'enfants : un moniteur ne fait l'appel que du groupe où il est programmé ce jour-là dans le Planning (ex. poste « Moniteur groupe 2 ») ; s'il n'est programmé nulle part, il ne peut pas faire d'appel. Le responsable et les admins voient tous les groupes et peuvent corriger un appel passé
- Tous les appels sont gardés. Ils se retrouvent dans un fichier par année scolaire (« Appel 2026-2027 ») dans l'onglet Fichiers, dossier du module (visible par ses membres seulement). Deux fichiers par année scolaire (septembre à août), en CSV (s'ouvre dans Excel ou Numbers) : « Appel 2026-2027 » (un appel après l'autre : date, groupe, enfant, présent, fait par ; une ligne vide entre deux jours) et « Présences 2026-2027 » (une ligne par enfant, une colonne par dimanche, total au bout). Ils sont dans un dossier « Appels » (créé tout seul la première fois, renommable et déplaçable, pas supprimable), sont fabriqués à l'ouverture (donc toujours à jour) et ne peuvent être ni supprimés ni renommés
- Pas de liste des derniers appels dans le module : tout est dans ces deux fichiers (décision de Shirel)
- Anniversaires : un onglet « Anniversaires » dans la brique Enfants, visible par tous les membres du module, rangé par date d'anniversaire de janvier à décembre (décision de Shirel), avec le prochain anniversaire mis en avant
- Allergies = donnée de santé, sensible pour la RGPD : à mentionner dans la page confidentialité et le formulaire d'accord des parents (étape 14)

### Documents types

- Un onglet « Autorisations » (nom choisi par Shirel) : des modèles (titre + texte avec des trous entre accolades, ex. `{enfant}`, `{lieu}`, `{date}`), et on les remplit pour fabriquer le document à imprimer (décisions de Shirel)
- Les trous `{enfant}`, `{date_naissance}`, `{groupe}`, `{parent}`, `{telephone_parent}`… se remplissent tout seuls depuis la brique Enfants (par une prise) ; les autres sont demandés au moment de remplir, une fois pour tous. Un trou laissé vide devient une ligne de pointillés à compléter à la main
- On coche des enfants (ou tout un groupe) : une page par enfant. Sans enfant coché : une seule page, à compléter à la main
- Tous les membres du module créent, modifient, suppriment et remplissent les modèles
- Deux modèles de départ dans chaque module : « Autorisation de sortie » et « Autorisation droit à l'image »
- Le résultat est une page à imprimer depuis le navigateur (ou « Enregistrer en PDF »), pas de fichier PDF fabriqué par le serveur. Rien n'est gardé des documents fabriqués (RGPD)
- En-tête (proposition C choisie par Shirel, sans logo) : nom de l'église et ville à gauche ; adresse et email à droite ; trait noir dessous. Puis le titre centré, le texte, « Fait à …, le … » et un cadre « Signature du parent ». Nom, adresse et email de l'église dans `config/app.php`
- Différent de Fichiers : Fichiers range des documents, Documents types les fabrique

### Module Administration

Module réservé aux admins et aux responsables, impossible à rejoindre. Les admins y voient tout ; chaque responsable n'y voit que ce qui concerne son service (demandes pour rejoindre le service, refus de service, articles en attente pour le Média), jamais celui des autres. Ces mêmes éléments apparaissent aussi dans le module du service, ex. les articles à publier sont visibles dans Administration et dans le module Média. Tous les membres de la Coordination sont admins, mais tous les admins ne sont pas dans la Coordination : d'où un module à part.

- Validation des comptes
- Gestion des modules : créer, choisir les briques, nommer les responsables
- Vue d'ensemble du planning : postes encore vides
- To-do des responsables : la brique Projets cochée dans Administration. Un bloc par service (« Responsable Média »…) ; seuls les admins créent les tâches, le responsable du service change leur statut. Chaque responsable ne voit que les blocs de ses services, les admins voient tout. Les tâches pas encore faites apparaissent aussi sur le Tableau de bord du responsable (« Mes tâches de responsable »). Une to-do propre à la Coordination va dans le module Coordination
- Les admins nomment les responsables et les autres admins, et gèrent les membres des groupes (qui n'ont pas de responsable)
- Construit avec deux briques réservées à ce module, cochées automatiquement : **Tous les comptes** (la liste des comptes validés, nommer ou retirer les admins ; sous-onglet « Demandes », avec leur nombre, pour les inscriptions et les demandes pour rejoindre un service) et **Modules** (créer un module, le renommer, le placer dans le menu, cocher ses briques, nommer ou retirer ses responsables)
- Sous-onglet Demandes : une carte par personne, avec son nom, puis la ligne « Inscription » (Valider / Refuser), puis une ligne par module demandé (Accepter / Refuser). Une fois le compte validé, la ligne devient « Compte validé » et les demandes restent en dessous ; la carte disparaît quand tout est traité. Les membres déjà inscrits qui demandent un service plus tard y apparaissent aussi
- Les admins voient toutes les cartes. Un responsable voit seulement les demandes pour ses services, y compris de comptes pas encore validés (« En attente de validation par un admin ») ; il ne valide pas les inscriptions et ne peut accepter ou refuser qu'une fois le compte validé
- Les responsables voient aussi les onglets Modules et « Tous les comptes », en lecture seule : seuls les admins modifient (créer, renommer, cocher les briques, nommer les responsables et les admins)
- Refuser une inscription supprime le compte en attente (la personne n'est pas de l'église)
- Valider un compte : les groupes cochés à l'inscription sont rejoints tout de suite, les services restent en demande pour leur responsable
- On ne peut pas retirer le dernier admin
- L'adresse d'un module (`/m/media`) est fabriquée à partir de son nom à la création et ne change plus ensuite, même si le module est renommé, pour ne pas casser les liens enregistrés
- Un responsable est choisi parmi les membres du service (« + Ajouter un responsable » déplie la liste des membres). Retirer un responsable le laisse membre du service
- Page d'un module : un seul cadre avec le nom (Renommer) et les responsables, puis un cadre Briques. Pas de numéros de position : les modules (place dans le menu), leurs briques (ordre des onglets) et les postes du Planning se rangent avec des flèches ▲▼, comme dans Setly
- Supprimer un module n'est pas possible pour l'instant : ses données (planning, fichiers…) partiraient avec (à décider quand il y aura de vraies données)

## Fonctionnalités communes

Ouvertes à tous les membres validés, quels que soient leurs modules.

### Tableau de bord

- Mes prochains services, tous modules confondus
- Bouton « Refuser » sur chaque service, avec un message de confirmation pour éviter les erreurs
- Prochains événements du calendrier
- Raccourcis vers mes modules
- Raccourci vers « Mes indisponibilités », seulement si on est dans au moins un service
- Pas d'articles du blog sur le Tableau de bord
- Les tâches des responsables (demandes, refus, articles en attente) sont dans le module Administration, pas sur le Tableau de bord

### Calendrier

- Deux vues, au choix (le dernier choix est retenu) : Mois (grille ; un point par jour occupé sur téléphone ; toucher un jour l'ouvre en grand dans une fenêtre, pour tout lire) et Liste (ce qui arrive dans les 3 prochains mois, la plus pratique sur téléphone). Dans la Liste, une case « Masquer les événements habituels » (retenue) cache les cultes du dimanche et les événements cochés « habituel » (réunion de prière…), pour voir ce qui sort de l'ordinaire. Pas de vue semaine ni jour : un calendrier d'église contient trop peu de choses pour qu'elles servent
- Fiche d'un événement : court texte (1 ou 2 lignes) et date obligatoires ; date de fin facultative (événement sur plusieurs jours : retraite, camp) ; heures de début et de fin facultatives (sans heure : toute la journée) ; lieu facultatif (vide = à l'église) ; description facultative ; case « Événement habituel »
- Seuls les admins créent, modifient et suppriment les événements
- Case « Afficher sur le site Église de Réveil » pour publier l'événement sur le site public
- Les cultes du planning apparaissent automatiquement dans le calendrier, avec « Tu sers : Média (Photo) » quand on y sert
- Lien pour ajouter le calendrier à son agenda personnel, mis à jour tout seul, comme dans Setly : les événements et seulement les cultes où l'on sert. Adresse personnelle et secrète, avec un bouton pour la changer si elle a été partagée par erreur. Seul le bouton « Ajouter à mon agenda » est visible ; les explications, l'adresse à copier et le changement d'adresse apparaissent sous « Comment l'ajouter à mon agenda ? »
- Sur le Tableau de bord : les 4 prochains événements (pas les cultes, déjà dans « Mes prochains services »)

## Les modules et leurs briques

L'admin peut ajouter ou retirer une brique à un module plus tard, sans code.

| Module | Type | Briques |
| --- | --- | --- |
| Louange (Setly) | Service | À définir plus tard |
| Accueil | Service | Membres, Planning, Fichiers |
| Éducation chrétienne | Service | Membres, Planning (postes Moniteur groupe 1, 2, 3), Fichiers, Enfants, Projets, Documents types |
| Média | Service | Membres, Planning, Publications, Fichiers |
| Coordination | Service | Membres, Planning, Projets, Fichiers |
| Groupes (Jeunes, Sœurs, Frères) | Groupe | En attente |
| Administration | Spécial (admins et responsables) | Membres (admins et responsables distingués), Fichiers, Projets, plus ses pages propres : validation des comptes, gestion des modules, postes vides, demandes, to-do des responsables |

## Hors périmètre

- Annuaire des membres : retiré
- Check-ins à l'entrée du culte : gérés par un autre système plus tard. La liste des enfants et l'appel par groupe sont, eux, dans la brique Enfants
- Setly pour d'autres églises (noyau + briques Chants et Planning) : possible grâce à l'architecture modulaire, pas pour cette version
- setlymusic.fr reste en ligne et intact jusqu'à la bascule

Briques à voir plus tard :

- Discussion : messagerie par module, codée par nous, messages en base et vérification toutes les quelques secondes ; pas de temps réel ni de notifications téléphone sur l'hébergement mutualisé
- Appel : bouton « Lancer un appel » par module, via kMeet d'Infomaniak (salles anonymes gratuites) ou Jitsi/JaaS intégré dans la page (tarifs à vérifier)
- Suivi des études : résumé et trace de ce qui a été étudié, piste pour les études bibliques des Sœurs
- Rencontres : dates des rencontres d'un groupe, en attente comme les groupes

## Ordre de construction

Chaque étape est testée avant de passer à la suivante. Les étapes 1 à 9 sont codées et testées en local (MAMP) ; rien n'est encore en ligne.

1. Socle réorganisé dans la nouvelle architecture (noyau, briques, gardien) et migration SQL réécrite avec le modèle modules + briques
2. Layout et menu automatique
3. Comptes : inscription (choix des modules, téléphone obligatoire), connexion, rester connecté, déconnexion, Mon compte
4. Administration minimale : valider les comptes, créer les modules en cochant leurs briques, nommer responsables et admins
5. Brique Membres : rôles, demandes pour rejoindre
6. Brique Planning, avec Mes indisponibilités et le Tableau de bord
7. Calendrier
8. Brique Fichiers
9. Brique Publications, avec le blog public
10. Brique Projets
11. Briques Enfants et Documents types
12. Site public
13. Mot de passe oublié, emails, newsletter (une fois l'envoi d'emails réglé)
14. RGPD avant la mise en ligne : mentions légales et page confidentialité
    - Fait (décisions de Shirel) : pages `/mentions-legales` et `/confidentialite` (liens dans le pied de page du site public, phrase sous l'inscription et la newsletter). Informations légales dans `config/app.php` (`eglise`) : forme juridique, numéro et directeur de la publication encore « À compléter ». Durées : compte tant qu'on fait partie de l'église ; enfants tant qu'ils viennent (tri chaque été) ; appels 3 ans après l'année scolaire (effacés par le robot) ; newsletter jusqu'à la désinscription ; tentatives de connexion ratées 1 jour (robot). Pas de bandeau cookies : seulement deux cookies indispensables (`ekklesia`, `ekklesia_souvenir`). 3e modèle de départ dans Autorisations : « Accord pour l'enregistrement des données »
    - Si une brique se met à garder une nouvelle donnée, ou plus longtemps : mettre à jour `templates/public/confidentialite.php`
15. Bascule : import des comptes et des chants de Setly, redirection de setlymusic.fr
    - Reportée (décision de Shirel) : en attendant, une brique provisoire « Setly Music » (réservée à la Louange) ajoute un onglet qui ouvre la page des événements de setlymusic.fr dans un nouvel onglet ; les membres s'y connectent avec leur compte Setly. Adresse dans `config/app.php` (`setly_adresse`)
    - Déjà décidé pour la bascule : toutes les fonctions de Setly seront reprises (versions et medleys, accords et transposition, pièces jointes et PDF, statistiques, chants à vérifier) ; brique Chants réservée à la Louange ; comptes Setly importés (ajoutés à la Louange s'ils existent déjà) ; découpage 15a Chants, 15b chants des cultes (dans le Planning), 15c import, 15d jour J. Maquette : `docs/maquette-setly.html`

## Questions ouvertes

Tout ce qui n'est pas encore décidé, recopié depuis chaque section. Réponses de Shirel du 10/11/2026 :
- Les comptes sont validés un par un par un admin (pas de validation en masse ni de code d'église)
- Seuil de vérification des fichiers : 20 Mo, confirmé
- Pas de groupe « Responsables »
- Anniversaires des enfants : faits (onglet Anniversaires de la brique Enfants)

Mis de côté (plus tard) :
- [ ] Groupes (Jeunes, Sœurs, Frères) : à quoi serviront-ils, un seul module « Groupes » avec des sous-groupes ou un module par groupe ?
- [ ] Responsables de service : les passer aussi admins ? Pour l'instant, ils ne sont que responsables de leur service
- [ ] Fichiers : un dossier comptabilité réservé à 2 ou 3 personnes
- [ ] Chants / Louange (Setly) : relire la maquette (`docs/maquette-setly.html`) au moment de la bascule ; accords en notation anglaise (D, G) ou française (Ré, Sol) ?
- [ ] Briques plus tard : Discussion, Appel, Suivi des études, Rencontres

En cours :
- [ ] Logo : la flamme et le logo « Église de Réveil Beauvais » (repris de l'ancien site) sont-ils les versions définitives ?
- [ ] Mise en ligne : dans une ou deux semaines, après que Shirel a montré le site et l'a fait valider
