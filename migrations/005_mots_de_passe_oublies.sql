-- ============================================================
-- Noyau — les liens « mot de passe oublié ».
-- On ne garde que l'empreinte du jeton (sha256), jamais le jeton lui-même :
-- quelqu'un qui lirait la base ne pourrait pas s'en servir.
-- Un lien vaut 1 heure et ne sert qu'une fois (utilise_le).
-- ============================================================

SET NAMES utf8mb4;

CREATE TABLE jetons_mot_de_passe (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    membre_id   INT NOT NULL,
    empreinte   CHAR(64) NOT NULL UNIQUE,
    cree_le     DATETIME NOT NULL,
    expire_le   DATETIME NOT NULL,
    utilise_le  DATETIME NULL,
    FOREIGN KEY (membre_id) REFERENCES membres(id) ON DELETE CASCADE,
    INDEX idx_membre (membre_id, cree_le)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
