#!/usr/bin/env bash
set -euo pipefail

SERVICE_DB="db"
BASE_NOM="ekklesia"
MDP_ROOT="root"
EMAIL_CIBLE="${1:-onesimeking@gmail.com}"

# Vérifie que le conteneur db tourne
if ! docker compose ps --status running --services | grep -q "^${SERVICE_DB}$"; then
  echo "Erreur : le service '${SERVICE_DB}' ne tourne pas. Lance d'abord : docker compose up -d"
  exit 1
fi

# Vérifie que le compte existe
EXISTE=$(docker compose exec -T "$SERVICE_DB" mariadb -u root "-p${MDP_ROOT}" "$BASE_NOM" -N -s -e \
  "SELECT COUNT(*) FROM membres WHERE email = '${EMAIL_CIBLE}';")

if [ "$EXISTE" -eq 0 ]; then
  echo "Erreur : aucun compte trouvé avec l'email '${EMAIL_CIBLE}' dans la base '${BASE_NOM}'."
  exit 1
fi

# Passe le compte en admin actif et valide
docker compose exec -T "$SERVICE_DB" mariadb -u root "-p${MDP_ROOT}" "$BASE_NOM" <<SQL
UPDATE membres
SET est_admin = 1,
    statut = 'actif',
    valide_le = COALESCE(valide_le, NOW())
WHERE email = '${EMAIL_CIBLE}';

SELECT id, prenom, nom, email, est_admin, statut, valide_le
FROM membres
WHERE email = '${EMAIL_CIBLE}';
SQL
