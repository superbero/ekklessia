-- ============================================================
-- Brique Projets — les projets et leurs tâches.
--
-- Une tâche appartient soit à un projet (dans un module ordinaire),
-- soit à un service (dans Administration : la to-do de ses responsables).
-- Jamais les deux : projet_id ou service_id, l'autre reste NULL.
-- ============================================================

SET NAMES utf8mb4;

CREATE TABLE projets (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    module_id   INT NOT NULL,
    titre       VARCHAR(150) NOT NULL,
    notes       TEXT NOT NULL,
    -- Archivé : visible seulement par les responsables du module et les admins
    archive     TINYINT(1) NOT NULL DEFAULT 0,
    cree_par    INT NULL,
    cree_le     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    archive_le  DATETIME NULL,
    FOREIGN KEY (module_id) REFERENCES modules(id) ON DELETE CASCADE,
    FOREIGN KEY (cree_par)  REFERENCES membres(id) ON DELETE SET NULL,
    INDEX idx_module (module_id, archive)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE projets_taches (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    module_id   INT NOT NULL,
    projet_id   INT NULL,
    -- Dans Administration : le service dont les responsables doivent faire la tâche
    service_id  INT NULL,
    texte       VARCHAR(255) NOT NULL,
    -- Qui doit la faire (facultatif). NULL aussi quand la personne quitte le module
    qui_id      INT NULL,
    -- Date limite, facultative
    echeance    DATE NULL,
    etat        ENUM('pas_commence', 'en_cours', 'fait') NOT NULL DEFAULT 'pas_commence',
    cree_par    INT NULL,
    cree_le     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (module_id)  REFERENCES modules(id)  ON DELETE CASCADE,
    FOREIGN KEY (projet_id)  REFERENCES projets(id)  ON DELETE CASCADE,
    FOREIGN KEY (service_id) REFERENCES modules(id)  ON DELETE CASCADE,
    FOREIGN KEY (qui_id)     REFERENCES membres(id)  ON DELETE SET NULL,
    FOREIGN KEY (cree_par)   REFERENCES membres(id)  ON DELETE SET NULL,
    INDEX idx_projet (projet_id),
    INDEX idx_service (module_id, service_id, etat)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
