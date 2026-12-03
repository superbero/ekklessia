-- ============================================================
-- Brique Planning — cochée dans le module Administration, après
-- Tous les comptes, Modules et Membres. Là, elle ne montre pas un planning
-- d'équipe mais la vue d'ensemble des postes encore vides sur les
-- prochains cultes, tous services confondus (décision du plan).
-- ============================================================

INSERT IGNORE INTO module_briques (module_id, brique, ordre)
SELECT id, 'planning', 4 FROM modules WHERE type = 'administration';
