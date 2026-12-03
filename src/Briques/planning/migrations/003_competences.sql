-- ============================================================
-- Brique Planning — rôle et poste, c'est la même chose (décision de Shirel).
-- Ce que chacun sait faire = les postes qu'il peut tenir, cochés dans
-- Planning › Équipe (comme dans Setly). Ces personnes sont proposées en
-- premier pour remplir le poste.
-- Le « rôle suggéré » d'un poste n'a plus de raison d'être.
-- ============================================================

SET NAMES utf8mb4;

CREATE TABLE planning_competences (
    poste_id   INT NOT NULL,
    membre_id  INT NOT NULL,
    PRIMARY KEY (poste_id, membre_id),
    FOREIGN KEY (poste_id)  REFERENCES planning_postes(id) ON DELETE CASCADE,
    FOREIGN KEY (membre_id) REFERENCES membres(id)         ON DELETE CASCADE,
    INDEX idx_membre (membre_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE planning_postes DROP COLUMN role_id;
