-- 006_setly_integration.sql
-- Configuration du pont SSO vers SetlyMusic

INSERT INTO parametres (cle, valeur) VALUES
    ('setly_communaute_code',        NULL),   -- généré au premier setup
    ('setly_communaute_nom',         NULL),   -- nom choisi à la création
    ('setly_communaute_configuree',  '0')     -- '1' après setup réussi
ON DUPLICATE KEY UPDATE valeur = VALUES(valeur);
