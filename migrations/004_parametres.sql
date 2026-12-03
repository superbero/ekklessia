-- ============================================================
-- Migration 004 — Les paramètres que les admins changent depuis le site,
-- sans toucher au code (ex. le seuil au-delà duquel un fichier déposé
-- attend l'accord d'un admin). Les réglages fixes, eux, restent dans
-- config/app.php.
-- ============================================================

SET NAMES utf8mb4;

CREATE TABLE parametres (
    cle         VARCHAR(100) PRIMARY KEY,
    valeur      TEXT NOT NULL,
    modifie_le  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
