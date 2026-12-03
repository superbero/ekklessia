-- ============================================================
-- Brique Publications — les articles et leurs images.
-- Le texte est gardé tel que l'auteur l'a tapé (avec ses **gras**, ## intertitres…) :
-- il est transformé en HTML à l'affichage, après échappement, jamais avant.
-- Les images ne sont pas en base : elles sont dans stockage/publications.
-- ============================================================

SET NAMES utf8mb4;

CREATE TABLE publications (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    module_id   INT NOT NULL,
    titre       VARCHAR(200) NOT NULL DEFAULT '',
    texte       MEDIUMTEXT NOT NULL,
    etat        ENUM('brouillon', 'en_attente', 'publie') NOT NULL DEFAULT 'brouillon',
    -- L'adresse sur le blog (/blog/{slug}), fixée à la première publication
    -- et gardée ensuite : un lien partagé ne casse pas si le titre change
    slug        VARCHAR(80) NULL UNIQUE,
    auteur_id   INT NULL,
    cree_le     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    modifie_le  DATETIME NULL,
    envoye_le   DATETIME NULL,
    publie_le   DATETIME NULL,
    publie_par  INT NULL,
    FOREIGN KEY (module_id)  REFERENCES modules(id) ON DELETE CASCADE,
    FOREIGN KEY (auteur_id)  REFERENCES membres(id) ON DELETE SET NULL,
    FOREIGN KEY (publie_par) REFERENCES membres(id) ON DELETE SET NULL,
    INDEX idx_etat (module_id, etat),
    INDEX idx_blog (etat, publie_le)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE publications_images (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    publication_id  INT NOT NULL,
    nom_stockage    CHAR(40) NOT NULL UNIQUE,
    type_mime       VARCHAR(50) NOT NULL,
    depose_par      INT NULL,
    depose_le       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (publication_id) REFERENCES publications(id) ON DELETE CASCADE,
    FOREIGN KEY (depose_par)     REFERENCES membres(id)      ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
