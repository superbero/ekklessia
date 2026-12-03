-- ============================================================
-- Brique Calendrier — les événements « habituels » (réunion de prière…),
-- qu'on peut masquer dans la vue Liste pour ne voir que ce qui sort de
-- l'ordinaire (demande de Shirel). Les cultes du dimanche le sont d'office.
-- ============================================================

ALTER TABLE evenements ADD COLUMN habituel TINYINT(1) NOT NULL DEFAULT 0 AFTER public;
