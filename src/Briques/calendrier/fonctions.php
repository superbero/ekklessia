<?php
declare(strict_types=1);

// ============================================================
// Logique de la brique Calendrier.
// Les événements concernent toute l'église (pas un module) : ces
// fonctions ne reçoivent donc pas d'id de module.
// ============================================================

const CALENDRIER_LONGUEUR_TITRE = 150;
const CALENDRIER_LONGUEUR_LIEU = 150;
const CALENDRIER_LONGUEUR_DESCRIPTION = 2000;

// ------------------------------------------------------------
// Événements
// ------------------------------------------------------------

function calendrier_evenement(int $evenement_id): ?array
{
    $req = base()->prepare('SELECT * FROM evenements WHERE id = ?');
    $req->execute([$evenement_id]);
    return $req->fetch() ?: null;
}

/**
 * Les événements qui touchent la période (ceux sur plusieurs jours aussi).
 */
function calendrier_evenements_entre(string $du, string $au): array
{
    $req = base()->prepare(
        'SELECT * FROM evenements
         WHERE date_debut <= ? AND COALESCE(date_fin, date_debut) >= ?
         ORDER BY date_debut, heure_debut IS NOT NULL, heure_debut'
    );
    $req->execute([$au, $du]);
    return $req->fetchAll();
}

/**
 * Lit et vérifie le formulaire d'un événement.
 * Renvoie [données propres, erreurs par champ].
 */
function calendrier_lire_formulaire(array $saisie): array
{
    $d = [
        'titre'       => trim((string) ($saisie['titre'] ?? '')),
        'date_debut'  => trim((string) ($saisie['date_debut'] ?? '')),
        'date_fin'    => trim((string) ($saisie['date_fin'] ?? '')),
        'heure_debut' => trim((string) ($saisie['heure_debut'] ?? '')),
        'heure_fin'   => trim((string) ($saisie['heure_fin'] ?? '')),
        'lieu'        => trim((string) ($saisie['lieu'] ?? '')),
        'description' => trim((string) ($saisie['description'] ?? '')),
        'public'      => !empty($saisie['public']),
        'habituel'    => !empty($saisie['habituel']),
    ];
    $erreurs = [];

    // Date et court texte obligatoires : sinon l'événement n'est pas créé (décision du plan)
    if ($d['titre'] === '') {
        $erreurs['titre'] = 'Écris un court texte (1 ou 2 lignes).';
    } elseif (mb_strlen($d['titre']) > CALENDRIER_LONGUEUR_TITRE) {
        $erreurs['titre'] = 'Trop long : ' . CALENDRIER_LONGUEUR_TITRE . ' caractères au maximum (la suite va dans la description).';
    }

    $date_valide = fn(string $date) => ($j = DateTimeImmutable::createFromFormat('!Y-m-d', $date)) && $j->format('Y-m-d') === $date;
    if (!$date_valide($d['date_debut'])) {
        $erreurs['date_debut'] = 'Choisis une date.';
    }
    if ($d['date_fin'] !== '' && !isset($erreurs['date_debut'])) {
        if (!$date_valide($d['date_fin'])) {
            $erreurs['date_fin'] = 'Date de fin invalide.';
        } elseif ($d['date_fin'] < $d['date_debut']) {
            $erreurs['date_fin'] = 'La date de fin doit être après la date de début.';
        } elseif ($d['date_fin'] === $d['date_debut']) {
            $d['date_fin'] = '';   // même jour : ce n'est pas un événement sur plusieurs jours
        }
    }

    $heure_valide = fn(string $heure) => (bool) preg_match('/^\d{2}:\d{2}$/', $heure);
    if ($d['heure_debut'] !== '' && !$heure_valide($d['heure_debut'])) {
        $erreurs['heures'] = 'Heure de début invalide.';
    } elseif ($d['heure_fin'] !== '' && !$heure_valide($d['heure_fin'])) {
        $erreurs['heures'] = 'Heure de fin invalide.';
    } elseif ($d['heure_fin'] !== '' && $d['heure_debut'] === '') {
        $erreurs['heures'] = 'Indique aussi l\'heure de début.';
    } elseif ($d['heure_fin'] !== '' && $d['date_fin'] === '' && $d['heure_fin'] <= $d['heure_debut']) {
        $erreurs['heures'] = 'La fin doit être après le début.';
    }

    if (mb_strlen($d['lieu']) > CALENDRIER_LONGUEUR_LIEU) {
        $erreurs['lieu'] = 'Le lieu est trop long.';
    }
    if (mb_strlen($d['description']) > CALENDRIER_LONGUEUR_DESCRIPTION) {
        $erreurs['description'] = 'La description est trop longue (' . CALENDRIER_LONGUEUR_DESCRIPTION . ' caractères au maximum).';
    }

    return [$d, $erreurs];
}

/**
 * Crée (sans $evenement_id) ou modifie un événement. Renvoie son id, ou les erreurs par champ.
 */
function calendrier_enregistrer_evenement(?int $evenement_id, array $saisie, int $par): int|array
{
    [$d, $erreurs] = calendrier_lire_formulaire($saisie);
    if ($erreurs !== []) {
        return $erreurs;
    }

    $valeurs = [
        $d['titre'], $d['date_debut'], $d['date_fin'] ?: null,
        $d['heure_debut'] ?: null, $d['heure_fin'] ?: null,
        $d['lieu'] ?: null, $d['description'] ?: null, $d['public'] ? 1 : 0, $d['habituel'] ? 1 : 0,
    ];

    if ($evenement_id === null) {
        base()->prepare(
            'INSERT INTO evenements (titre, date_debut, date_fin, heure_debut, heure_fin, lieu, description, public, habituel, cree_par)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        )->execute([...$valeurs, $par]);
        return (int) base()->lastInsertId();
    }

    base()->prepare(
        'UPDATE evenements SET titre = ?, date_debut = ?, date_fin = ?, heure_debut = ?, heure_fin = ?,
                lieu = ?, description = ?, public = ?, habituel = ? WHERE id = ?'
    )->execute([...$valeurs, $evenement_id]);
    return $evenement_id;
}

function calendrier_supprimer_evenement(int $evenement_id): void
{
    base()->prepare('DELETE FROM evenements WHERE id = ?')->execute([$evenement_id]);
}

// ------------------------------------------------------------
// Ce que montre le calendrier : événements + ce que les briques y mettent
// ------------------------------------------------------------

/**
 * Tout ce qui se passe entre deux dates (incluses), rangé par jour :
 * [date => [éléments]], chaque jour trié par heure (« toute la journée » d'abord).
 * Un événement sur plusieurs jours apparaît chaque jour (marqué 'suite'
 * les jours d'après), pour qu'il se voie dans la grille du mois.
 */
function calendrier_elements(array $membre, string $du, string $au): array
{
    $par_jour = [];

    foreach (calendrier_evenements_entre($du, $au) as $ev) {
        $premier = $ev['date_debut'];
        $dernier = $ev['date_fin'] ?? $ev['date_debut'];
        for ($jour = new DateTimeImmutable(max($premier, $du)); $jour->format('Y-m-d') <= min($dernier, $au); $jour = $jour->modify('+1 day')) {
            $date = $jour->format('Y-m-d');
            $par_jour[$date][] = [
                'date'          => $date,
                'heure_debut'   => $date === $premier ? $ev['heure_debut'] : null,
                'heure_fin'     => $date === $dernier ? $ev['heure_fin'] : null,
                'titre'         => $ev['titre'],
                'detail'        => $ev['date_fin'] ? 'Du ' . date_longue($premier) . ' au ' . date_longue($dernier) : null,
                'lieu'          => $ev['lieu'],
                'description'   => $ev['description'],
                'lien'          => null,
                'pour_moi'      => true,   // les événements vont dans l'agenda de tout le monde
                'habituel'      => (bool) $ev['habituel'],
                'evenement_id'  => (int) $ev['id'],
                'suite'         => $date !== $premier,
                'sorte'         => 'evenement',
            ];
        }
    }

    // Ce que les autres briques y mettent (les cultes du Planning…)
    foreach (contributions_globales('calendrier', $membre, $du, $au) as $code => $elements) {
        foreach ($elements as $el) {
            $par_jour[$el['date']][] = $el + ['lieu' => null, 'description' => null, 'evenement_id' => null, 'suite' => false,
                                               'sorte' => $code, 'habituel' => false];
        }
    }

    foreach ($par_jour as &$elements) {
        usort($elements, fn($a, $b) => [$a['heure_debut'] !== null, $a['heure_debut']] <=> [$b['heure_debut'] !== null, $b['heure_debut']]);
    }
    unset($elements);
    ksort($par_jour);
    return $par_jour;
}

/**
 * L'heure d'un élément à l'écran : « 19 h – 22 h », « 19 h », ou « Toute la journée ».
 */
function calendrier_horaire(array $el): string
{
    if ($el['heure_debut'] === null) {
        return $el['suite'] ? 'Suite' : 'Toute la journée';
    }
    return heure_courte($el['heure_debut']) . ($el['heure_fin'] ? ' – ' . heure_courte($el['heure_fin']) : '');
}

/**
 * Prise « tableau_de_bord » : les prochains événements (pas les cultes,
 * déjà présents dans « Mes prochains services »). Rien à montrer : pas de bloc.
 */
function calendrier_bloc_tableau_de_bord(array $membre, array $modules): ?array
{
    $req = base()->prepare(
        'SELECT * FROM evenements WHERE COALESCE(date_fin, date_debut) >= ?
         ORDER BY date_debut, heure_debut IS NOT NULL, heure_debut LIMIT 4'
    );
    $req->execute([date('Y-m-d')]);
    $evenements = $req->fetchAll();
    if ($evenements === []) {
        return null;
    }
    return [
        'titre'   => 'Prochains événements',
        'contenu' => rendre_template_brique('calendrier', 'tableau-de-bord', ['evenements' => $evenements]),
    ];
}

// ------------------------------------------------------------
// L'agenda personnel (lien à ajouter dans son téléphone, comme dans Setly)
// ------------------------------------------------------------

/**
 * Le jeton secret de l'adresse d'agenda de la personne (créé au premier besoin).
 */
function calendrier_jeton(int $membre_id): string
{
    $req = base()->prepare('SELECT jeton FROM calendrier_jetons WHERE membre_id = ?');
    $req->execute([$membre_id]);
    $jeton = $req->fetchColumn();
    if (is_string($jeton)) {
        return $jeton;
    }
    return calendrier_changer_jeton($membre_id);
}

/**
 * Nouveau jeton : l'ancienne adresse ne marche plus (si elle a été partagée par erreur).
 */
function calendrier_changer_jeton(int $membre_id): string
{
    $jeton = bin2hex(random_bytes(20));   // 40 caractères, impossible à deviner
    base()->prepare('INSERT INTO calendrier_jetons (membre_id, jeton) VALUES (?, ?) ON DUPLICATE KEY UPDATE jeton = VALUES(jeton)')
          ->execute([$membre_id, $jeton]);
    return $jeton;
}

/**
 * Le membre (validé) à qui appartient ce jeton, ou null.
 */
function calendrier_membre_par_jeton(string $jeton): ?array
{
    if (!preg_match('/^[a-f0-9]{40}$/', $jeton)) {
        return null;
    }
    $req = base()->prepare(
        "SELECT mb.id, mb.prenom, mb.nom, mb.est_admin, mb.statut FROM calendrier_jetons j
         JOIN membres mb ON mb.id = j.membre_id WHERE j.jeton = ? AND mb.statut = 'actif'"
    );
    $req->execute([$jeton]);
    return $req->fetch() ?: null;
}

/**
 * L'adresse de l'agenda personnel, telle qu'on la colle dans son téléphone.
 */
function calendrier_adresse_agenda(string $jeton): string
{
    $hote = $_SERVER['HTTP_HOST'] ?? parse_url(APP_URL, PHP_URL_HOST);
    $schema = !empty($_SERVER['HTTPS']) ? 'https' : 'http';
    return $schema . '://' . $hote . '/calendrier/agenda?jeton=' . $jeton;
}

/**
 * Le fichier d'agenda (format iCalendar, lu par les téléphones et Google
 * Agenda) : les événements, et seulement les cultes où la personne sert
 * (décision de Shirel), avec ses postes.
 */
function calendrier_ics(array $membre): string
{
    $du = (new DateTimeImmutable('-1 month'))->format('Y-m-d');
    $au = (new DateTimeImmutable('+6 months'))->format('Y-m-d');
    $paris = new DateTimeZone('Europe/Paris');
    $utc = new DateTimeZone('UTC');
    $en_utc = fn(string $date, string $heure) => (new DateTimeImmutable($date . ' ' . $heure, $paris))->setTimezone($utc)->format('Ymd\THis\Z');

    $lignes = [
        'BEGIN:VCALENDAR',
        'VERSION:2.0',
        'PRODID:-//' . APP_NOM . '//Calendrier//FR',
        'CALSCALE:GREGORIAN',
        'X-WR-CALNAME:' . calendrier_ics_texte(APP_NOM),
        'X-WR-TIMEZONE:Europe/Paris',
    ];

    $deja = [];
    foreach (calendrier_elements($membre, $du, $au) as $date => $elements) {
        foreach ($elements as $el) {
            if (!$el['pour_moi'] || $el['suite']) {
                continue;   // cultes où je ne sers pas, et suite d'un événement déjà écrit en entier
            }
            if ($el['evenement_id'] !== null) {
                $ev = calendrier_evenement($el['evenement_id']);
                if (isset($deja[$ev['id']])) {
                    continue;
                }
                $deja[$ev['id']] = true;
                $uid = 'evenement-' . $ev['id'];
                $debut = $ev['date_debut'];
                $fin = $ev['date_fin'] ?? $ev['date_debut'];
                $heure_debut = $ev['heure_debut'];
                $heure_fin = $ev['heure_fin'];
            } else {
                $uid = $el['sorte'] . '-' . $date . '-' . substr(md5($el['titre'] . $el['heure_debut']), 0, 8);
                $debut = $fin = $date;
                $heure_debut = $el['heure_debut'];
                $heure_fin = $el['heure_fin'];
            }

            $lignes[] = 'BEGIN:VEVENT';
            $lignes[] = 'UID:' . $uid . '@' . (parse_url(APP_URL, PHP_URL_HOST) ?: 'ekklesia');
            $lignes[] = 'DTSTAMP:' . gmdate('Ymd\THis\Z');
            if ($heure_debut === null) {
                // Toute la journée : la fin est le lendemain du dernier jour (règle du format)
                $lignes[] = 'DTSTART;VALUE=DATE:' . str_replace('-', '', $debut);
                $lignes[] = 'DTEND;VALUE=DATE:' . (new DateTimeImmutable($fin))->modify('+1 day')->format('Ymd');
            } else {
                $lignes[] = 'DTSTART:' . $en_utc($debut, $heure_debut);
                // Sans heure de fin, on compte une heure
                $lignes[] = 'DTEND:' . ($heure_fin ? $en_utc($fin, $heure_fin) : $en_utc($debut, (new DateTimeImmutable($heure_debut))->modify('+1 hour')->format('H:i:s')));
            }
            $lignes[] = 'SUMMARY:' . calendrier_ics_texte($el['titre'] . ($el['detail'] && $el['evenement_id'] === null ? ' — ' . $el['detail'] : ''));
            if ($el['lieu']) {
                $lignes[] = 'LOCATION:' . calendrier_ics_texte($el['lieu']);
            }
            if ($el['description']) {
                $lignes[] = 'DESCRIPTION:' . calendrier_ics_texte($el['description']);
            }
            $lignes[] = 'END:VEVENT';
        }
    }
    $lignes[] = 'END:VCALENDAR';

    return implode("\r\n", array_map('calendrier_ics_plier', $lignes)) . "\r\n";
}

/**
 * Échappe un texte pour le format iCalendar (virgules, points-virgules, retours à la ligne).
 */
function calendrier_ics_texte(string $texte): string
{
    return str_replace(['\\', "\r\n", "\n", ',', ';'], ['\\\\', '\\n', '\\n', '\\,', '\\;'], $texte);
}

/**
 * Le format impose des lignes de 75 octets au plus : on coupe sans casser
 * un caractère accentué en deux (mb_strcut coupe entre deux caractères).
 */
function calendrier_ics_plier(string $ligne): string
{
    $morceaux = [];
    while (strlen($ligne) > 75) {
        $morceau = mb_strcut($ligne, 0, 75, 'UTF-8');
        $morceaux[] = $morceau;
        $ligne = ' ' . substr($ligne, strlen($morceau));
    }
    $morceaux[] = $ligne;
    return implode("\r\n", $morceaux);
}

/**
 * Prise « evenements_publics » : les prochains événements cochés « Afficher
 * sur le site Église de Réveil », en cours ou à venir, du plus proche au plus lointain.
 */
function calendrier_evenements_publics(int $limite): array
{
    $req = base()->prepare(
        'SELECT date_debut, date_fin, heure_debut, heure_fin, titre, lieu, description FROM evenements
         WHERE public = 1 AND COALESCE(date_fin, date_debut) >= CURDATE()
         ORDER BY date_debut, heure_debut IS NOT NULL, heure_debut
         LIMIT ' . max(1, $limite)
    );
    $req->execute();
    return $req->fetchAll();
}
