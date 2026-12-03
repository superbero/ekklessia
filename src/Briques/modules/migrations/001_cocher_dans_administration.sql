-- ============================================================
-- Brique Modules — coche la brique dans le module Administration,
-- après la brique Comptes. Elle y est réservée : ce n'est pas aux
-- admins de la cocher à la main.
-- ============================================================

INSERT IGNORE INTO module_briques (module_id, brique, ordre)
SELECT id, 'modules', 2 FROM modules WHERE type = 'administration';
