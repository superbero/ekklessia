-- ============================================================
-- Brique Publications — la newsletter : chaque article publié part par
-- email aux abonnés (visiteurs compris), envoyé par paquets par le robot.
-- ============================================================

SET NAMES utf8mb4;

-- « Envoyer aux abonnés » (coché d'office), et le moment où la liste
-- d'envoi a été préparée : un article n'est jamais envoyé deux fois,
-- même s'il est retiré du blog puis republié.
ALTER TABLE publications
    ADD COLUMN newsletter TINYINT(1) NOT NULL DEFAULT 1,
    ADD COLUMN newsletter_prepare_le DATETIME NULL;

-- Les articles déjà en ligne avant la newsletter ne partent pas d'un coup
UPDATE publications SET newsletter_prepare_le = NOW() WHERE etat = 'publie';

-- Les abonnés. Le jeton sert aux liens « confirmer » et « se désinscrire ».
-- confirme_le NULL = pas encore confirmé (effacé au bout de 7 jours).
CREATE TABLE publications_abonnes (
    id                       INT AUTO_INCREMENT PRIMARY KEY,
    email                    VARCHAR(255) NOT NULL UNIQUE,
    jeton                    CHAR(64) NOT NULL UNIQUE,
    cree_le                  DATETIME NOT NULL,
    confirmation_envoyee_le  DATETIME NULL,
    confirme_le              DATETIME NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- La file d'envoi : une ligne par article et par abonné.
CREATE TABLE publications_envois (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    publication_id  INT NOT NULL,
    abonne_id       INT NOT NULL,
    envoye_le       DATETIME NULL,
    tentatives      TINYINT NOT NULL DEFAULT 0,
    erreur          VARCHAR(255) NULL,
    UNIQUE KEY unique_envoi (publication_id, abonne_id),
    FOREIGN KEY (publication_id) REFERENCES publications(id) ON DELETE CASCADE,
    FOREIGN KEY (abonne_id)      REFERENCES publications_abonnes(id) ON DELETE CASCADE,
    INDEX idx_attente (envoye_le, tentatives)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
