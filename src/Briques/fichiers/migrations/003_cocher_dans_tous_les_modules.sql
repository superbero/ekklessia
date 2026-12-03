-- Chaque module a son dossier Fichiers (brique « toujours » cochée).
-- Les nouveaux modules la reçoivent à leur création ; ici, les modules existants.
INSERT INTO module_briques (module_id, brique, ordre)
SELECT m.id, 'fichiers', 99
FROM modules m
WHERE NOT EXISTS (SELECT 1 FROM module_briques b WHERE b.module_id = m.id AND b.brique = 'fichiers');
