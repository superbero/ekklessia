-- ============================================================
-- Brique Chants — Tables supplémentaires (Option B : import Setly complet).
-- Ajoute versions, accords, pièces jointes depuis Setly.
-- ============================================================

SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS versions_chant (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    chant_id    INT NOT NULL,
    nom         VARCHAR(100) NOT NULL,
    tonalite    VARCHAR(10) NULL,
    ordre       INT NOT NULL DEFAULT 0,
    supprimee   TINYINT(1) NOT NULL DEFAULT 0,
    chart_type  VARCHAR(20) NOT NULL DEFAULT 'structured',
    chart_text  LONGTEXT NULL,
    created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (chant_id) REFERENCES chants(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS version_chants (
    version_id  INT NOT NULL,
    chant_id    INT NOT NULL,
    ordre       INT NOT NULL DEFAULT 0,
    PRIMARY KEY (version_id, chant_id),
    FOREIGN KEY (version_id) REFERENCES versions_chant(id) ON DELETE CASCADE,
    FOREIGN KEY (chant_id)  REFERENCES chants(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS accords_version (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    version_id   INT NOT NULL,
    ligne_index  INT NOT NULL,
    position     INT NOT NULL,
    accord       VARCHAR(20) NOT NULL,
    UNIQUE KEY uk_accords_version_pos (version_id, ligne_index, position),
    FOREIGN KEY (version_id) REFERENCES versions_chant(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS pieces_jointes (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    chant_id     INT NOT NULL,
    version_id   INT NULL,
    nom          VARCHAR(150) NOT NULL,
    type         ENUM('fichier','lien') NOT NULL,
    url          VARCHAR(500) NULL,
    chemin       VARCHAR(255) NULL,
    ordre        INT NOT NULL DEFAULT 0,
    created_at   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (chant_id)   REFERENCES chants(id) ON DELETE CASCADE,
    FOREIGN KEY (version_id) REFERENCES versions_chant(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Enregistrement de la migration
INSERT IGNORE INTO migrations (nom, passee_le) VALUES ('chants/002_versions_et_pieces_jointes', NOW());