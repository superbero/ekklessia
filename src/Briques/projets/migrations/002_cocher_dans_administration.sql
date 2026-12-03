-- ============================================================
-- Brique Projets — cochée dans le module Administration, après le Planning.
-- Là, elle ne montre pas des projets mais la to-do de chaque service :
-- les tâches que les admins donnent aux responsables (décision de Shirel).
-- Pour l'instant, c'est le seul module où elle est cochée ; les autres
-- la cocheront depuis Administration › Modules.
-- ============================================================

INSERT IGNORE INTO module_briques (module_id, brique, ordre)
SELECT id, 'projets', 5 FROM modules WHERE type = 'administration';
