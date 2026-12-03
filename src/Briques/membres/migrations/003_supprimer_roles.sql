-- ============================================================
-- Brique Membres — les « rôles » disparaissent : rôle et poste, c'est la
-- même chose (décision de Shirel). Ce que chacun sait faire est désormais
-- coché dans Planning › Équipe, sur les postes du service.
-- Les rôles déjà donnés ont été recopiés vers les postes du même nom
-- avant cette migration (base locale, rien n'était encore en ligne).
-- ============================================================

DROP TABLE membre_roles;
DROP TABLE module_roles;
