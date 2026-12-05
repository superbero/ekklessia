-- ============================================================
-- Brique Calendrier — lien avec SetlyMusic (webhook Phase 2).
-- Ajoute setly_id pour retrouver un événement Ekklesia depuis Setly
-- quand un culte est créé/modifié/supprimé dans Setly.
-- ============================================================

SET NAMES utf8mb4;

ALTER TABLE evenements
    ADD COLUMN setly_id INT NULL AFTER id,
    ADD UNIQUE INDEX idx_setly_id (setly_id);
