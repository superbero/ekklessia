-- ============================================================
-- Brique Calendrier — les événements, et le lien d'agenda de chacun.
-- ============================================================

SET NAMES utf8mb4;

CREATE TABLE evenements (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    -- Le court texte obligatoire (1 ou 2 lignes, décision du plan)
    titre        VARCHAR(150) NOT NULL,
    date_debut   DATE NOT NULL,
    -- Facultative : pour un événement sur plusieurs jours (retraite, camp…)
    date_fin     DATE NULL,
    -- Facultatives : sans heure, l'événement dure toute la journée
    heure_debut  TIME NULL,
    heure_fin    TIME NULL,
    -- Vide = à l'église (pas besoin de l'écrire à chaque fois)
    lieu         VARCHAR(150) NULL,
    description  TEXT NULL,
    -- Coché : l'événement sera publié sur le site public (étape 12)
    public       TINYINT(1) NOT NULL DEFAULT 0,
    cree_par     INT NULL,
    cree_le      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (cree_par) REFERENCES membres(id) ON DELETE SET NULL,
    INDEX idx_dates (date_debut, date_fin)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Le jeton secret de l'adresse d'agenda de chacun : celui qui l'a peut lire
-- l'agenda de la personne, d'où le bouton pour le changer.
CREATE TABLE calendrier_jetons (
    membre_id  INT PRIMARY KEY,
    jeton      CHAR(40) NOT NULL UNIQUE,
    FOREIGN KEY (membre_id) REFERENCES membres(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
