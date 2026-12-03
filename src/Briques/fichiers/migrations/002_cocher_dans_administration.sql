-- ============================================================
-- Brique Fichiers — cochée dans le module Administration (décision du plan) :
-- les fichiers à vérifier, le réglage du seuil, et le dossier de
-- l'Administration (réservé aux admins et aux responsables).
-- ============================================================

INSERT IGNORE INTO module_briques (module_id, brique, ordre)
SELECT id, 'fichiers', 5 FROM modules WHERE type = 'administration';
