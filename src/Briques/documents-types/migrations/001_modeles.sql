-- ============================================================
-- Brique Documents types — les modèles de documents.
-- Le texte est gardé tel qu'il a été tapé, avec ses trous {enfant}, {lieu}…
-- et ses **gras** : il est transformé en page à imprimer à chaque fois,
-- après échappement. Les documents fabriqués, eux, ne sont jamais gardés.
-- ============================================================

SET NAMES utf8mb4;

CREATE TABLE documents_types_modeles (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    module_id    INT NOT NULL,
    titre        VARCHAR(150) NOT NULL,
    texte        TEXT NOT NULL,
    -- 1 = « Fait à …, le … » et un cadre « Signature du parent » en bas de la page
    signature    TINYINT(1) NOT NULL DEFAULT 1,
    modifie_par  INT NULL,
    modifie_le   DATETIME NOT NULL,
    FOREIGN KEY (module_id)   REFERENCES modules(id) ON DELETE CASCADE,
    FOREIGN KEY (modifie_par) REFERENCES membres(id) ON DELETE SET NULL,
    INDEX idx_module (module_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
