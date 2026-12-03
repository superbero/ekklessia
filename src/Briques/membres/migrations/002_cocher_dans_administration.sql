-- ============================================================
-- Brique Membres — cochée dans le module Administration (décision du plan :
-- « Membres (admins et responsables distingués) »), après Demandes et Modules.
-- Dans les services, ce sont les admins qui la cochent depuis
-- Administration › Modules : les noms des modules ne sont pas écrits dans le code.
-- ============================================================

INSERT IGNORE INTO module_briques (module_id, brique, ordre)
SELECT id, 'membres', 3 FROM modules WHERE type = 'administration';
