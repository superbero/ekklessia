-- ============================================================
-- Brique Membres — les rôles propres à chaque module.
-- Ex : Louange → chantre, pianiste ; Éducation chrétienne → moniteur groupe 1.
-- Une personne peut avoir plusieurs rôles dans un module.
-- Le Planning s'en servira pour proposer en premier les bonnes
-- personnes à un poste (ex. les « pianistes » pour le piano).
-- ============================================================

SET NAMES utf8mb4;

CREATE TABLE module_roles (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    module_id  INT NOT NULL,
    nom        VARCHAR(60) NOT NULL,
    -- Deux rôles du même nom dans un module n'auraient pas de sens
    UNIQUE KEY unique_role_par_module (module_id, nom),
    FOREIGN KEY (module_id) REFERENCES modules(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE membre_roles (
    role_id    INT NOT NULL,
    membre_id  INT NOT NULL,
    PRIMARY KEY (role_id, membre_id),
    -- Supprimer un rôle le retire à tout le monde ; supprimer un compte efface ses rôles
    FOREIGN KEY (role_id)   REFERENCES module_roles(id) ON DELETE CASCADE,
    FOREIGN KEY (membre_id) REFERENCES membres(id)      ON DELETE CASCADE,
    INDEX idx_membre (membre_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
