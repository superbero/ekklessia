-- ============================================================
-- Migration 002 — Tentatives de connexion ratées
-- Sert à bloquer un email pendant 15 minutes après 5 échecs,
-- pour qu'un pirate ne puisse pas essayer des milliers de mots
-- de passe à la suite (attaque par « force brute »).
-- Sauvegarder la base avant de l'exécuter.
-- ============================================================

SET NAMES utf8mb4;

CREATE TABLE tentatives_connexion (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    -- L'email tapé, même s'il ne correspond à aucun compte :
    -- sinon on révélerait quels emails existent
    email      VARCHAR(255) NOT NULL,
    -- Gardée pour pouvoir repérer une attaque venant d'une même machine
    ip         VARCHAR(45)  NOT NULL,
    tentee_le  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_email_date (email, tentee_le)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO migrations (nom) VALUES ('noyau/002_tentatives_connexion');
