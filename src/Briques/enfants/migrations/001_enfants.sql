-- ============================================================
-- Brique Enfants — groupes, enfants, appels.
--
-- Les appels gardent une copie du nom du groupe et de l'enfant : si un
-- groupe ou un enfant est supprimé plus tard, l'historique des appels de
-- l'année reste lisible (décision de Shirel : tous les appels sont gardés).
-- ============================================================

SET NAMES utf8mb4;

CREATE TABLE enfants_groupes (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    module_id  INT NOT NULL,
    nom        VARCHAR(60) NOT NULL,
    -- Le poste du Planning qui fait l'appel de ce groupe (ex. « Moniteur groupe 1 »).
    -- Pas de clé étrangère : Enfants ne doit pas casser si le Planning change ;
    -- un poste supprimé est simplement ignoré.
    poste_id   INT NULL,
    ordre      INT NOT NULL DEFAULT 0,
    UNIQUE KEY unique_groupe (module_id, nom),
    FOREIGN KEY (module_id) REFERENCES modules(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE enfants (
    id                 INT AUTO_INCREMENT PRIMARY KEY,
    module_id          INT NOT NULL,
    groupe_id          INT NULL,
    prenom             VARCHAR(100) NOT NULL,
    nom                VARCHAR(100) NOT NULL,
    date_naissance     DATE NOT NULL,
    parent1_nom        VARCHAR(150) NOT NULL,
    parent1_telephone  VARCHAR(20)  NOT NULL,
    parent2_nom        VARCHAR(150) NULL,
    parent2_telephone  VARCHAR(20)  NULL,
    -- Allergies et ce que les moniteurs doivent savoir (donnée de santé : sensible)
    a_savoir           VARCHAR(500) NOT NULL DEFAULT '',
    -- Date de l'accord des parents : obligatoire, pas d'enfant sans accord
    accord_le          DATE NOT NULL,
    ajoute_par         INT NULL,
    ajoute_le          TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (module_id)  REFERENCES modules(id)          ON DELETE CASCADE,
    FOREIGN KEY (groupe_id)  REFERENCES enfants_groupes(id)  ON DELETE SET NULL,
    FOREIGN KEY (ajoute_par) REFERENCES membres(id)          ON DELETE SET NULL,
    INDEX idx_module (module_id, groupe_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Un appel = un groupe, un jour. Le refaire remplace le précédent.
CREATE TABLE enfants_appels (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    module_id   INT NOT NULL,
    groupe_id   INT NULL,
    groupe_nom  VARCHAR(60) NOT NULL,
    date_appel  DATE NOT NULL,
    fait_par    INT NULL,
    fait_le     DATETIME NOT NULL,
    UNIQUE KEY unique_appel (groupe_id, date_appel),
    FOREIGN KEY (module_id) REFERENCES modules(id)          ON DELETE CASCADE,
    FOREIGN KEY (groupe_id) REFERENCES enfants_groupes(id)  ON DELETE SET NULL,
    FOREIGN KEY (fait_par)  REFERENCES membres(id)          ON DELETE SET NULL,
    INDEX idx_date (module_id, date_appel)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE enfants_presences (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    appel_id    INT NOT NULL,
    enfant_id   INT NULL,
    enfant_nom  VARCHAR(201) NOT NULL,
    present     TINYINT(1) NOT NULL,
    UNIQUE KEY unique_presence (appel_id, enfant_id),
    FOREIGN KEY (appel_id)  REFERENCES enfants_appels(id) ON DELETE CASCADE,
    FOREIGN KEY (enfant_id) REFERENCES enfants(id)        ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
