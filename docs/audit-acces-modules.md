# Audit d'accès aux modules — 2 décembre 2026

## Objet

Vérifier la promesse centrale d'Ekklesia : **un membre d'un service ne peut ni voir ni
modifier les données d'un autre service**, et les trois niveaux (`membre`, `responsable`,
`admin`) sont appliqués partout.

Cet audit est **statique** : lecture du code, sans base de données ni navigateur (la
machine d'audit n'a ni PHP ni MySQL). Tous les fichiers PHP ont en revanche été vérifiés
avec `php -l` (PHP 8.3, via Docker) : aucune erreur de syntaxe.

## Verdict

Le modèle est sain et appliqué avec constance :

- un seul point d'entrée (`public/index.php`) et un seul gardien (`src/Noyau/routeur.php`) ;
- l'appartenance vient de `module_membres` (`statut = 'accepte'`), jamais d'un paramètre
  d'URL ;
- le rôle est recalculé à chaque requête (`role_dans_module()`), pas mis en session ;
- une page de brique n'est ouvrable que si la brique est cochée pour ce module **et** si
  le niveau demandé est atteint ;
- les fonctions de données reçoivent l'id du module et filtrent dessus.

**Aucune fuite de lecture entre deux services ordinaires n'a été trouvée** dans les
chemins audités. Deux défauts d'**écriture** ont été trouvés dans la brique Fichiers ;
ils sont corrigés (voir plus bas).

## Défauts trouvés

### 1. Critique (corrigé) — un responsable pouvait supprimer un fichier de n'importe quel module

**Fichier** : `src/Briques/fichiers/fonctions.php`, ancienne fonction
`fichiers_supprimer(int $fichier_id)` (ligne 357 avant correction).

**Chemin d'attaque** : un responsable du module A ouvre `/m/A/fichiers` (il a le droit de
gérer son dossier), puis envoie un POST `action=supprimer&cible=<id d'un fichier du module B>`.
Le jeton CSRF est valide, l'appartenance à A est valide, et la suppression se faisait
uniquement par id.

**Impact** : perte de données dans un autre service, dans le dossier racine ou dans
Administration. Aucune lecture n'était possible, mais un fichier pouvait être détruit.

**Correction** :

- `fichiers_supprimer(?array $module, int $fichier_id)` vérifie maintenant que le fichier
  appartient bien au lieu courant (`fichiers_est_du_lieu()`), sinon répond « Ce fichier
  n'existe plus » ;
- la page Administration › Fichiers › « À vérifier » (admins seulement) utilise
  `fichiers_supprimer_a_verifier()`, qui peut supprimer un dépôt de n'importe quel module ;
- l'effacement disque + base est partagé par `fichiers_effacer_fichier()`.

Fichiers modifiés : `src/Briques/fichiers/fonctions.php` (lignes 366-410) et
`src/Briques/fichiers/pages/index.php` (ligne 33).

### 2. Moyen (corrigé) — un dossier pouvait être créé sous le dossier d'un autre module

**Fichier** : `src/Briques/fichiers/fonctions.php`, `fichiers_creer_dossier()`.

**Cause** : `?dossier=<id>` vient de l'URL. La page l'utilisait pour créer un sous-dossier
**avant** de vérifier que ce dossier existait dans le module courant. La fonction
insérait `parent_id` tel quel.

**Impact** : un responsable pouvait accrocher un dossier de son module sous le dossier
d'un autre module. Le dossier devenait orphelin (invisible dans les deux arborescences),
faussait les chemins affichés et pouvait être emporté par une suppression de dossier
ultérieure. Pas de lecture de fichiers, mais atteinte à l'intégrité.

**Correction** : `fichiers_creer_dossier()` vérifie que le parent appartient au même lieu.
En défense supplémentaire, la remontée des sous-dossiers lors d'une suppression filtre
aussi sur `module_id` (`fichiers_supprimer_dossier()`, ligne 219).

## À faire avant la mise en ligne

### 3. Moyen (non corrigé) — `public/diagnostic.php` reste accessible sans compte

Le fichier est un vrai fichier, donc le `.htaccess` le laisse passer **sans passer par le
gardien**. Il affiche la version de PHP, les chemins absolus, la présence des tables, le
nombre de modules et le droit d'écriture dans `stockage/`, et écrit puis efface un fichier
de test à chaque visite.

Ce n'est pas une donnée de service, mais c'est de l'information utile à un attaquant.
Le commentaire du fichier dit déjà « À supprimer avant l'ouverture aux membres ».
**À supprimer du serveur le jour de la mise en ligne** (ou à réserver à `APP_DEBUG` +
`127.0.0.1`, comme les routes `test_local`).

### 4. Décision à prendre — le dossier Administration est lisible par tous les responsables

`fichiers_peut_voir()` s'appuie sur `role_dans_module()`. Pour le module Administration,
tout responsable est considéré comme « membre » : il peut donc lire les fichiers approuvés
du dossier Administration.

C'est cohérent avec « chaque module a son dossier, visible par ses membres », mais pas
avec « les responsables gèrent le dossier de leur module » si des documents sensibles
(comptabilité, dossiers personnels) sont rangés là. Le plan laisse d'ailleurs ouverte la
question d'un dossier comptabilité réservé à quelques personnes.

**Recommandation** : si des documents sensibles doivent aller dans Administration,
restreindre la lecture de ce dossier aux admins (et prévoir un dossier séparé pour les
personnes concernées). Sinon, ne rien changer, mais le documenter.

## Vérifié et conforme (pas des défauts)

- **Responsables en lecture seule** sur « Tous les comptes » et « Modules » : les
  formulaires sont refusés aux non-admins, la décision sur les demandes est limitée à
  `services_geres_par()`.
- **Avertissement de double réservation** : un responsable apprend qu'une personne sert
  ailleurs le même jour. C'est voulu par le plan (éviter les doublons), pas une fuite.
- **Enfants** : tous les membres du module voient les coordonnées des parents et les
  allergies ; décision explicite de Shirel.
- **Cultes, calendrier, blog** : données globales ou publiques par conception.
- **Admins** : `a_le_niveau()` leur ouvre tous les modules ; c'est le rôle prévu.
- **Blog** : seuls les articles `publie` dont `publie_le <= NOW()` sont lisibles ; les
  images suivent l'état de leur article ; le HTML est échappé avant mise en forme.
- **Agenda iCalendar** : jeton de 40 caractères hexadécimaux, membre actif vérifié, données
  de la seule personne concernée.
- **Fichiers** : lecture filtrée par appartenance au module ; un fichier « en attente »
  n'est visible que par son déposant et les admins ; les fichiers sont servis par PHP
  depuis `stockage/`, jamais par une URL directe.

## Couverture brique par brique

| Brique | Points vérifiés | Résultat |
| --- | --- | --- |
| Calendrier | événements (admins), agenda par jeton, événements publics | conforme |
| Comptes | validation/refus (admins), décisions de demandes par service | conforme |
| Documents types | modèles et enfants filtrés par `module_id` | conforme |
| Enfants | liste, ajout/modification/suppression, appel par poste tenu | conforme |
| Fichiers | lecture, dépôt, ouverture, dossiers, suppression | 2 défauts corrigés |
| Membres | liste du module, demandes, retrait (responsables/admins) | conforme |
| Modules | écritures réservées aux admins, lecture seule pour les responsables | conforme |
| Planning | postes et affectations filtrés par module ; vue Administration limitée aux services du responsable | conforme |
| Projets | `module_id` partout ; to-do Administration limitée aux services du responsable | conforme |
| Publications | brouillons par auteur, publication par responsable, blog public filtré | conforme |
| Setly | simple lien externe, aucune donnée | conforme |

## Limites de l'audit

- Pas de test dynamique : ni connexion, ni requête HTTP, ni base. Les corrections ont été
  relues et passées à `php -l`, pas rejouées dans l'application.
- L'injection SQL, le XSS, la force brute et la gestion de session n'ont été vérifiés que
  par lecture des helpers concernés (`requêtes préparées`, `e()`, `verrouillage`, cookies).
  Un audit dédié reste souhaitable avant l'ouverture.
- Les fichiers de configuration (`config/db.php`, `config/email.php`) n'existent pas dans
  cette copie ; la configuration de production n'a donc pas été auditée.

## Fichiers modifiés par cet audit

- `src/Briques/fichiers/fonctions.php`
- `src/Briques/fichiers/pages/index.php`
