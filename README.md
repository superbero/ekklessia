# Ekklesia · Église de Réveil (Beauvais)

Le site **eglisedereveil.fr** a deux côtés, sur le même domaine :

- **le site public** pour les visiteurs : accueil (verset du jour, prochains rendez-vous, dernier article), Qui sommes-nous, Vie de l'église, blog, newsletter, mentions légales et confidentialité ;
- **Ekklesia**, l'espace membres après connexion (environ 100 comptes) : planning des services, calendrier, fichiers, articles, projets, enfants, autorisations…

Ekklesia est organisé en **modules** (un service ou un groupe de l'église : Louange, Accueil, Média, Éducation chrétienne…) et en **briques** (une fonctionnalité codée une seule fois et cochée dans les modules qui en ont besoin : Membres, Planning, Fichiers…). Créer un module ne demande aucun code : un admin lui donne un nom et coche ses briques.

PHP 8.4 (compatible 8.3), MySQL, **sans framework ni dépendance externe**. Hébergé chez Infomaniak (hébergement mutualisé).

## Les documents à lire

| Fichier | Contenu |
| --- | --- |
| `docs/plan-ekklesia.md` | Le plan complet : chaque fonctionnalité et chaque décision. **Il fait foi.** |
| `CLAUDE.md` | Où en est le projet, les règles du code, la liste de mise en ligne |
| `docs/cadrage-initial.pdf` | Le premier cadrage (en partie dépassé par le plan) |
| `docs/ancien-site/` | L'ancien site public, repris pour l'étape 12 |
| `docs/maquette-setly.html` | La maquette des futures pages de chants (bascule de Setly, à venir) |

## Comment le code est rangé

```
public/            Seul dossier visible depuis internet (racine du site)
  index.php        Le « gardien » : toutes les adresses passent par lui
  assets/          CSS (ekklesia.css, site.css, documents.css), JS, polices, images
src/
  bootstrap.php    Démarrage : chemins, configuration, session, noyau
  Noyau/           Ce que tout le site partage : base, comptes, droits, menu,
                   routeur, emails, robot, outils des formulaires
  Pages/           Les pages hors des modules (accueil, connexion, Mon compte…)
    routes.php     La liste de ces pages et qui peut les ouvrir
  Briques/{code}/  Une brique : brique.php (sa fiche), fonctions.php,
                   pages/, templates/, migrations/
templates/         L'affichage commun (habillages, emails, site public)
migrations/        Les changements de base du noyau (001_…, 002_…)
config/            Réglages (app.php) et secrets (db.php, email.php : jamais sur GitHub)
stockage/          Fichiers déposés par les membres (hors de public/, jamais sur GitHub)
taches/robot.php   Le robot, lancé toutes les 10 minutes par Infomaniak
```

Règles principales (détaillées dans `CLAUDE.md`) : tout en français, une page ne vérifie jamais les droits elle-même (le gardien le fait), pas de SQL dans les pages, tout affichage passe par `e()`, chaque fonction d'une brique commence par son code, et la base ne change que par des migrations numérotées.

## Installer le site sur un Mac (MAMP)

1. Copier le projet dans `htdocs`, et régler dans MAMP le **Document root sur le dossier `public/`**.
2. Créer une base MySQL `ekklesia` (utf8mb4).
3. Copier `config/db.exemple.php` en `config/db.php` et y mettre les identifiants (MAMP : `127.0.0.1`, port `8889`, `root` / `root`).
4. Copier `config/email.exemple.php` en `config/email.php` et mettre `'mode' => 'fichier'` : sur le Mac, les emails ne partent pas, ils s'affichent sur la page `/emails`.
5. Passer les migrations de la base (voir plus bas), puis ouvrir http://localhost:8888.

## La base de données : les migrations

Chaque changement de la base est un fichier numéroté : `migrations/` pour le noyau, `src/Briques/{code}/migrations/` pour chaque brique. Un admin les passe depuis la page **`/migrations`**, dans l'ordre ; elles sont enregistrées et ne repassent jamais. On ne recrée jamais la base, et on fait une sauvegarde avant chaque migration.

## Les emails et le robot

- Les emails (validation de compte, mot de passe oublié, newsletter) partent par la boîte **`contact@eglisedereveil.fr`** d'Infomaniak. Réglages dans `config/email.php`.
- Le **robot** fait le travail en arrière-plan : envoyer la newsletter par paquets, effacer les données qui ont dépassé leur durée de conservation (RGPD). En ligne, une tâche planifiée Infomaniak lance `php taches/robot.php` toutes les 10 minutes ; sur le Mac, la page **`/robot`** (admins) le lance à la main.

## Comptes de test (base locale seulement)

| Compte | Mot de passe | Rôle |
| --- | --- | --- |
| `admin@test.local` | `Essai-2026!` | Admin général |
| `prenom.nom@test.local` (ex. `marie.lefevre@test.local`) | `Essai-2026!` | Membres et responsables de services (voir `CLAUDE.md`) |

À supprimer avant la mise en ligne, avec les données fictives (enfants, appels, culte de test) : la liste est dans `CLAUDE.md`.

## Mettre en ligne chez Infomaniak

La liste complète est dans `CLAUDE.md`. En résumé :

1. Envoyer le code sur le serveur, la racine du site pointant sur `public/`.
2. Créer la base, puis `config/db.php` avec ses identifiants.
3. `config/email.php` en mode `smtp`, avec le mot de passe de la boîte `contact@`.
4. Passer les migrations depuis `/migrations`.
5. Créer la tâche planifiée du robot (toutes les 10 minutes).
6. Vérifier les informations légales dans `config/app.php`, mettre `debug` à `false`.
7. Le jour du lancement officiel : `site_public.visible_sur_google` à `true`.

`setlymusic.fr` reste en ligne tant que la bascule de Setly n'est pas faite : on n'y touche pas.
