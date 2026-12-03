-- ============================================================
-- Brique Fichiers — dossiers et fichiers.
-- module_id NULL = le dossier « Église de Réveil », visible par tous ;
-- sinon le dossier du module, visible par ses membres.
-- Le contenu des fichiers n'est pas en base : il est dans stockage/fichiers,
-- sous un nom tiré au hasard (nom_stockage).
-- ============================================================

SET NAMES utf8mb4;

CREATE TABLE fichiers_dossiers (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    module_id  INT NULL,
    -- NULL = directement dans le dossier du module (ou d'« Église de Réveil »)
    parent_id  INT NULL,
    nom        VARCHAR(100) NOT NULL,
    cree_par   INT NULL,
    cree_le    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (module_id) REFERENCES modules(id)           ON DELETE CASCADE,
    FOREIGN KEY (parent_id) REFERENCES fichiers_dossiers(id) ON DELETE CASCADE,
    FOREIGN KEY (cree_par)  REFERENCES membres(id)           ON DELETE SET NULL,
    INDEX idx_lieu (module_id, parent_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE fichiers (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    module_id     INT NULL,
    dossier_id    INT NULL,
    -- Le nom affiché (celui du fichier déposé, renommable)
    nom           VARCHAR(200) NOT NULL,
    -- Le nom sur le disque : tiré au hasard, jamais celui donné par le visiteur
    nom_stockage  CHAR(40) NOT NULL UNIQUE,
    type_mime     VARCHAR(100) NOT NULL,
    taille        BIGINT UNSIGNED NOT NULL,
    depose_par    INT NULL,
    depose_le     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    -- Au-dessus du seuil (20 Mo par défaut) : invisible pour les autres jusqu'à l'accord d'un admin
    en_attente    TINYINT(1) NOT NULL DEFAULT 0,
    -- Tout dépôt est signalé aux admins (compteur « fichiers à vérifier »)
    a_verifier    TINYINT(1) NOT NULL DEFAULT 1,
    verifie_par   INT NULL,
    verifie_le    DATETIME NULL,
    FOREIGN KEY (module_id)   REFERENCES modules(id)           ON DELETE CASCADE,
    FOREIGN KEY (dossier_id)  REFERENCES fichiers_dossiers(id) ON DELETE CASCADE,
    FOREIGN KEY (depose_par)  REFERENCES membres(id)           ON DELETE SET NULL,
    FOREIGN KEY (verifie_par) REFERENCES membres(id)           ON DELETE SET NULL,
    INDEX idx_lieu (module_id, dossier_id),
    INDEX idx_a_verifier (a_verifier)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
