-- ============================================================
-- Brique Planning — sortes de cultes et vraie heure de fin.
--
-- 'dimanche'        créé automatiquement chaque semaine
-- 'special'         ajouté à la main par un responsable ou un admin (Noël…)
-- 'soiree_louange'  ajouté par un responsable de la Louange ou un admin
--
-- Le culte du dimanche finit à 12 h 30 ; il ne passe dans l'historique
-- qu'à 20 h (réglage 'historique' de config/app.php), pour que le planning
-- du jour reste affiché toute la journée.
-- ============================================================

ALTER TABLE cultes
    ADD COLUMN type ENUM('dimanche', 'special', 'soiree_louange') NOT NULL DEFAULT 'special' AFTER titre;

UPDATE cultes SET type = 'dimanche' WHERE automatique = 1;
UPDATE cultes SET heure_fin = '12:30:00' WHERE automatique = 1 AND heure_fin = '20:00:00';
