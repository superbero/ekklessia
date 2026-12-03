-- ============================================================
-- Brique Planning — les indisponibilités, par jours entiers.
-- Déclarées une seule fois pour tous ses services (Mon compte).
-- Servent à avertir le responsable qui programme quelqu'un ce jour-là
-- (jamais à bloquer : décision du plan).
-- ============================================================

SET NAMES utf8mb4;

CREATE TABLE indisponibilites (
    membre_id  INT NOT NULL,
    date_jour  DATE NOT NULL,
    PRIMARY KEY (membre_id, date_jour),
    FOREIGN KEY (membre_id) REFERENCES membres(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
