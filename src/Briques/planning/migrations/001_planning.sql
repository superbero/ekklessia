-- ============================================================
-- Brique Planning — cultes, postes, affectations.
--
-- Un culte est commun à tous les services : on le crée une fois, puis
-- chaque service y place ses postes. Une seule table d'affectations pour
-- tous les modules (décision du plan) : chaque module n'en affiche que
-- sa partie, via ses postes.
-- ============================================================

SET NAMES utf8mb4;

CREATE TABLE cultes (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    date_culte   DATE NOT NULL,
    heure_debut  TIME NOT NULL,
    -- Un culte est « passé » après son heure de fin (le dimanche : 20 h)
    heure_fin    TIME NOT NULL,
    titre        VARCHAR(100) NULL,
    -- 1 = créé tout seul (culte du dimanche), 0 = créé par quelqu'un
    automatique  TINYINT(1) NOT NULL DEFAULT 0,
    -- NULL si la personne a supprimé son compte depuis
    cree_par     INT NULL,
    cree_le      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (cree_par) REFERENCES membres(id) ON DELETE SET NULL,
    INDEX idx_date (date_culte)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Le catalogue de postes de chaque module (Louange : clavier, chant…)
CREATE TABLE planning_postes (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    module_id  INT NOT NULL,
    nom        VARCHAR(60) NOT NULL,
    -- Rôle suggéré (brique Membres) : ses titulaires sont proposés en premier.
    -- Pas de clé étrangère vers module_roles : le Planning ne doit pas casser
    -- si la brique Membres disparaît ; un rôle supprimé est simplement ignoré.
    role_id    INT NULL,
    ordre      INT NOT NULL DEFAULT 0,
    UNIQUE KEY unique_poste_par_module (module_id, nom),
    FOREIGN KEY (module_id) REFERENCES modules(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Qui sert à quel poste, à quel culte. Plusieurs personnes possibles par poste.
CREATE TABLE planning_affectations (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    culte_id     INT NOT NULL,
    poste_id     INT NOT NULL,
    membre_id    INT NOT NULL,
    affecte_par  INT NULL,
    affecte_le   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_affectation (culte_id, poste_id, membre_id),
    FOREIGN KEY (culte_id)    REFERENCES cultes(id)          ON DELETE CASCADE,
    FOREIGN KEY (poste_id)    REFERENCES planning_postes(id) ON DELETE CASCADE,
    FOREIGN KEY (membre_id)   REFERENCES membres(id)         ON DELETE CASCADE,
    FOREIGN KEY (affecte_par) REFERENCES membres(id)         ON DELETE SET NULL,
    -- Pour « mes prochains services » et l'avertissement « déjà programmé ce jour-là »
    INDEX idx_membre (membre_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Un poste dont on n'a pas besoin à ce culte (ex. pas de guitare ce dimanche) :
-- il n'est pas compté comme vide.
CREATE TABLE planning_postes_inutiles (
    culte_id  INT NOT NULL,
    poste_id  INT NOT NULL,
    PRIMARY KEY (culte_id, poste_id),
    FOREIGN KEY (culte_id) REFERENCES cultes(id)          ON DELETE CASCADE,
    FOREIGN KEY (poste_id) REFERENCES planning_postes(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Les refus : « Paul a refusé » reste affiché sur le poste jusqu'à ce
-- que le responsable y mette quelqu'un.
CREATE TABLE planning_refus (
    culte_id   INT NOT NULL,
    poste_id   INT NOT NULL,
    membre_id  INT NOT NULL,
    refuse_le  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (culte_id, poste_id, membre_id),
    FOREIGN KEY (culte_id)  REFERENCES cultes(id)          ON DELETE CASCADE,
    FOREIGN KEY (poste_id)  REFERENCES planning_postes(id) ON DELETE CASCADE,
    FOREIGN KEY (membre_id) REFERENCES membres(id)         ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
