-- ============================================================
-- Migration 003 — La brique de démonstration n'existe plus (fin de l'étape 5).
-- Ses coches dans les modules ne servent plus à rien : le noyau les
-- ignorait déjà, on fait simplement le ménage.
-- ============================================================

DELETE FROM module_briques WHERE brique = 'demo';
