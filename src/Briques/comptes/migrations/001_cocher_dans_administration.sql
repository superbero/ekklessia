-- ============================================================
-- Brique Comptes — coche la brique dans le module Administration.
-- Elle y est réservée : ce n'est pas aux admins de la cocher à la main
-- (sans elle, personne ne pourrait valider les comptes).
-- ============================================================

INSERT IGNORE INTO module_briques (module_id, brique, ordre)
SELECT id, 'comptes', 1 FROM modules WHERE type = 'administration';
