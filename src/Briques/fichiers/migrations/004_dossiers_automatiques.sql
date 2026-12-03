-- ============================================================
-- Brique Fichiers — dossiers créés pour une brique (ex. « Appels » de la
-- brique Enfants, qui contient les fichiers d'appel fabriqués à la demande).
--
-- C'est un vrai dossier : on peut le renommer, le déplacer, y déposer
-- d'autres fichiers (décision de Shirel). On le retrouve grâce à sa marque
-- (ex. 'enfants:Appels'), pas à son nom. Il ne peut pas être supprimé, car
-- les fichiers d'appel qu'il contient ne doivent jamais disparaître.
-- ============================================================

ALTER TABLE fichiers_dossiers
    ADD COLUMN automatique VARCHAR(100) NULL AFTER nom,
    ADD UNIQUE KEY unique_automatique (module_id, automatique);
