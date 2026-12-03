-- ============================================================
-- Migration 001 — Tables du noyau (comptes, modules, droits)
-- À exécuter UNE fois dans phpMyAdmin, sur la base vide.
-- Les changements suivants se feront dans 002_..., 003_...
-- (jamais en recréant la base : leçon n°8).
-- Les tables propres à une brique sont dans le dossier
-- migrations/ de cette brique, pas ici.
-- ============================================================

-- Ce fichier est en UTF-8 : on le dit à MySQL, sinon selon l'outil
-- utilisé pour l'importer, « Média » peut être enregistré « MÃ©dia ».
SET NAMES utf8mb4;

-- Garde la trace des migrations déjà passées, pour ne jamais
-- en passer une deux fois. Le nom inclut le dossier d'origine
-- (ex. 'noyau/001_noyau', 'membres/001_roles').
CREATE TABLE migrations (
    nom        VARCHAR(150) PRIMARY KEY,
    passee_le  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Comptes
-- ------------------------------------------------------------
CREATE TABLE membres (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    prenom        VARCHAR(100) NOT NULL,
    nom           VARCHAR(100) NOT NULL,
    email         VARCHAR(255) NOT NULL UNIQUE,
    -- Obligatoire : sert aux messages WhatsApp du planning
    telephone     VARCHAR(20)  NOT NULL,
    -- Empreinte password_hash(), jamais le mot de passe en clair
    mot_de_passe  VARCHAR(255) NOT NULL,
    -- Un admin voit tout ; c'est indépendant des modules
    est_admin     TINYINT(1)   NOT NULL DEFAULT 0,
    -- Pas de statut « désactivé » : quand quelqu'un quitte l'église,
    -- son compte est supprimé avec ses données (décision du plan)
    statut        ENUM('en_attente', 'actif') NOT NULL DEFAULT 'en_attente',
    cree_le       TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    valide_le     DATETIME     NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Modules (services et groupes)
-- ------------------------------------------------------------
CREATE TABLE modules (
    id       INT AUTO_INCREMENT PRIMARY KEY,
    nom      VARCHAR(100) NOT NULL,
    -- Le nom dans l'URL : /m/{slug}/... (minuscules, chiffres, tirets)
    slug     VARCHAR(50)  NOT NULL UNIQUE,
    -- 'administration' : module spécial, impossible à rejoindre,
    -- ses membres sont calculés (admins + responsables)
    type     ENUM('service', 'groupe', 'administration') NOT NULL,
    -- Position dans le menu
    ordre    INT NOT NULL DEFAULT 0,
    cree_le  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Briques cochées pour chaque module.
-- La brique est désignée par le nom de son dossier dans src/Briques/
-- (ex. 'planning') et non par un id : la liste des briques existantes
-- vient du code, ainsi la base ne peut pas annoncer une brique qui
-- n'existe pas dans le code (leçon n°4).
CREATE TABLE module_briques (
    module_id  INT NOT NULL,
    brique     VARCHAR(50) NOT NULL,
    ordre      INT NOT NULL DEFAULT 0,
    PRIMARY KEY (module_id, brique),
    FOREIGN KEY (module_id) REFERENCES modules(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Qui fait partie de quel module, et les demandes pour rejoindre.
-- Une seule table pour les deux : une demande acceptée devient
-- simplement une appartenance, et une demande refusée reste visible
-- pour le membre (décision du plan).
CREATE TABLE module_membres (
    module_id   INT NOT NULL,
    membre_id   INT NOT NULL,
    -- Les groupes n'ont pas de responsable : seul 'membre' y est utilisé
    role        ENUM('membre', 'responsable') NOT NULL DEFAULT 'membre',
    statut      ENUM('demande', 'accepte', 'refuse') NOT NULL DEFAULT 'demande',
    demande_le  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    decide_le   DATETIME NULL,
    -- Qui a accepté ou refusé ; NULL si cette personne a supprimé son compte
    decide_par  INT NULL,
    PRIMARY KEY (module_id, membre_id),
    FOREIGN KEY (module_id)  REFERENCES modules(id)  ON DELETE CASCADE,
    FOREIGN KEY (membre_id)  REFERENCES membres(id)  ON DELETE CASCADE,
    FOREIGN KEY (decide_par) REFERENCES membres(id)  ON DELETE SET NULL,
    -- Pour retrouver vite « tous les modules de tel membre »
    INDEX idx_membre (membre_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- « Rester connecté » 30 jours (méthode sélecteur + jeton)
-- On stocke l'empreinte du jeton, pas le jeton : si la base fuite,
-- les cookies volés ne peuvent pas être reconstruits.
-- ------------------------------------------------------------
CREATE TABLE sessions_persistantes (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    membre_id   INT NOT NULL,
    selecteur   CHAR(32) NOT NULL UNIQUE,
    jeton_hash  CHAR(64) NOT NULL,
    expire_le   DATETIME NOT NULL,
    cree_le     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (membre_id) REFERENCES membres(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Données de départ
-- Les modules sont créés ici pour pouvoir tester avant l'étape 4 ;
-- ensuite l'admin les gérera depuis Administration, sans SQL.
-- Pas encore de briques : aucune n'est codée.
-- ------------------------------------------------------------
INSERT INTO modules (nom, slug, type, ordre) VALUES
    ('Louange',              'louange',              'service',        1),
    ('Accueil',              'accueil',              'service',        2),
    ('Éducation chrétienne', 'education-chretienne', 'service',        3),
    ('Média',                'media',                'service',        4),
    ('Coordination',         'coordination',         'service',        5),
    ('Administration',       'administration',       'administration', 99);

INSERT INTO migrations (nom) VALUES ('noyau/001_noyau');
