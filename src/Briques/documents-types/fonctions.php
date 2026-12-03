<?php
declare(strict_types=1);

// ============================================================
// Brique Documents types : la logique (modèles, trous, mise en page).
// Chaque fonction qui touche aux données reçoit l'id du module en premier
// et filtre dessus (règle des données).
// ============================================================

const DOCUMENTS_TYPES_LONGUEUR_TITRE = 150;
const DOCUMENTS_TYPES_LONGUEUR_TEXTE = 8000;

// Un trou : {des_minuscules_chiffres_ou_soulignés}, accents permis. Ex : {enfant}, {heure_départ}
const DOCUMENTS_TYPES_TROU = '/\{([\p{Ll}0-9_]{1,40})\}/u';

// ------------------------------------------------------------
// Modèles
// ------------------------------------------------------------

function documents_types_modeles(int $module_id): array
{
    $req = base()->prepare('SELECT id, titre, texte, signature, modifie_le FROM documents_types_modeles WHERE module_id = ? ORDER BY titre');
    $req->execute([$module_id]);
    return $req->fetchAll();
}

function documents_types_modele(int $module_id, int $modele_id): ?array
{
    $req = base()->prepare('SELECT id, titre, texte, signature FROM documents_types_modeles WHERE id = ? AND module_id = ?');
    $req->execute([$modele_id, $module_id]);
    return $req->fetch() ?: null;
}

/**
 * Vérifie un modèle tapé. Renvoie [champ => message] (vide si tout va bien).
 */
function documents_types_erreurs(string $titre, string $texte): array
{
    $erreurs = [];
    if ($titre === '') {
        $erreurs['titre'] = 'Donne un titre au document.';
    } elseif (mb_strlen($titre) > DOCUMENTS_TYPES_LONGUEUR_TITRE) {
        $erreurs['titre'] = 'Le titre est trop long (' . DOCUMENTS_TYPES_LONGUEUR_TITRE . ' caractères au plus).';
    }
    if ($texte === '') {
        $erreurs['texte'] = 'Écris le texte du document.';
    } elseif (mb_strlen($texte) > DOCUMENTS_TYPES_LONGUEUR_TEXTE) {
        $erreurs['texte'] = 'Le texte est trop long (' . DOCUMENTS_TYPES_LONGUEUR_TEXTE . ' caractères au plus).';
    }
    return $erreurs;
}

/**
 * Crée (sans id) ou modifie un modèle. Renvoie son id.
 * $par : qui l'a fait (null pour les modèles de départ, créés par personne).
 */
function documents_types_enregistrer(int $module_id, ?int $modele_id, string $titre, string $texte, bool $signature, ?int $par): int
{
    if ($modele_id === null) {
        $req = base()->prepare(
            'INSERT INTO documents_types_modeles (module_id, titre, texte, signature, modifie_par, modifie_le) VALUES (?, ?, ?, ?, ?, NOW())'
        );
        $req->execute([$module_id, $titre, $texte, $signature ? 1 : 0, $par]);
        return (int) base()->lastInsertId();
    }
    $req = base()->prepare(
        'UPDATE documents_types_modeles SET titre = ?, texte = ?, signature = ?, modifie_par = ?, modifie_le = NOW() WHERE id = ? AND module_id = ?'
    );
    $req->execute([$titre, $texte, $signature ? 1 : 0, $par, $modele_id, $module_id]);
    return $modele_id;
}

function documents_types_supprimer(int $module_id, int $modele_id): void
{
    $req = base()->prepare('DELETE FROM documents_types_modeles WHERE id = ? AND module_id = ?');
    $req->execute([$modele_id, $module_id]);
}

/**
 * La première fois qu'on ouvre la brique dans un module, on y met les deux
 * modèles de départ (décision de Shirel). Une seule fois : si on les supprime
 * ensuite, ils ne reviennent pas (on le retient dans les paramètres).
 */
function documents_types_assurer_modeles_de_depart(int $module_id): void
{
    $cle = 'documents_types_depart_' . $module_id;
    if (parametre($cle, '0') === '1') {
        return;
    }
    $eglise = reglage('eglise')['nom_dans_une_phrase'] ?? 'l\'église';

    documents_types_enregistrer($module_id, null, 'Autorisation de sortie',
        "Je soussigné(e) {parent}, responsable légal de l'enfant **{enfant}**, né(e) le {date_naissance}, "
        . "l'autorise à participer à la sortie organisée par $eglise :\n\n"
        . "**Lieu :** {lieu}\n**Date :** {date}\n**Départ :** {heure_départ} · **Retour prévu :** {heure_retour}\n\n"
        . "J'autorise les responsables de la sortie à prendre, en cas d'urgence, toutes les mesures nécessaires "
        . "(soins, hospitalisation).\n\nTéléphone joignable pendant la sortie : {telephone_parent}",
        true, null);   // créé par personne : modèle de départ

    documents_types_enregistrer($module_id, null, 'Autorisation droit à l\'image',
        "Je soussigné(e) {parent}, responsable légal de l'enfant **{enfant}**, autorise $eglise à photographier "
        . "ou filmer mon enfant pendant ses activités, et à utiliser ces images sur ses supports de communication "
        . "(site internet, réseaux sociaux, affiches), sans contrepartie.\n\n"
        . "Cette autorisation est valable pour l'année {annee} et peut être retirée à tout moment, sur simple demande.",
        true, null);   // créé par personne : modèle de départ

    enregistrer_parametre($cle, '1');
}

/**
 * Le 3e modèle de départ (étape 14, RGPD) : l'accord des parents pour
 * enregistrer les données de leur enfant, allergies comprises (donnée de santé).
 * À part des deux premiers, pour qu'il arrive aussi dans les modules qui les
 * avaient déjà. Une seule fois par module, comme eux.
 */
function documents_types_assurer_modele_donnees(int $module_id): void
{
    $cle = 'documents_types_depart_donnees_' . $module_id;
    if (parametre($cle, '0') === '1') {
        return;
    }
    $eglise = reglage('eglise', []);
    $nom = $eglise['nom_dans_une_phrase'] ?? 'l\'église';
    $email = $eglise['email_donnees'] ?? '';

    documents_types_enregistrer($module_id, null, 'Accord pour l\'enregistrement des données',
        "Je soussigné(e) {parent}, responsable légal de l'enfant **{enfant}**, né(e) le {date_naissance}, "
        . "accepte que $nom enregistre dans son espace membres les informations suivantes :\n\n"
        . "- le prénom, le nom et la date de naissance de mon enfant, et son groupe ;\n"
        . "- les noms et numéros de téléphone de ses parents ;\n"
        . "- **ce que les moniteurs doivent savoir pour sa sécurité (allergies, santé)**, que je choisis d'indiquer.\n\n"
        . "Ces informations servent uniquement à accueillir mon enfant et à faire l'appel. Seuls les moniteurs de l'éducation "
        . "chrétienne les voient. Elles sont effacées quand mon enfant ne vient plus ; les listes d'appel sont gardées 3 ans.\n\n"
        . "Je peux demander à tout moment à les voir, à les corriger ou à les effacer, en écrivant à $email.",
        true, null);

    enregistrer_parametre($cle, '1');
}

// ------------------------------------------------------------
// Les trous et ce qui les remplit
// ------------------------------------------------------------

/**
 * Les trous d'un texte, dans l'ordre, sans doublon. Ex : ['parent', 'enfant', 'lieu']
 */
function documents_types_trous(string $texte): array
{
    preg_match_all(DOCUMENTS_TYPES_TROU, $texte, $trouves);
    return array_values(array_unique($trouves[1]));
}

/**
 * Ce que les autres briques du module savent remplir (prise « personnes_documents »).
 * Renvoie ['champs' => [cle => libellé], 'titre' => 'Enfants', 'groupes' => [groupe => [id => personne]]],
 * ou null si aucune brique du module n'en fournit (ex. Enfants pas cochée).
 */
function documents_types_source(array $module): ?array
{
    foreach (contributions_module('personnes_documents', $module) as $source) {
        return $source;   // une seule source pour l'instant : les enfants
    }
    return null;
}

/**
 * Comment demander un trou dans le formulaire : une date, une heure ou du texte.
 */
function documents_types_sorte(string $trou): string
{
    if (str_contains($trou, 'date')) {
        return 'date';
    }
    return str_contains($trou, 'heure') ? 'time' : 'text';
}

/**
 * Le libellé d'un trou à taper : 'heure_départ' → « Heure départ ».
 */
function documents_types_libelle(string $trou): string
{
    return mb_strtoupper(mb_substr($trou, 0, 1)) . str_replace('_', ' ', mb_substr($trou, 1));
}

/**
 * Met une valeur tapée au propre : une date en toutes lettres, une heure courte.
 */
function documents_types_valeur(string $trou, string $valeur): string
{
    $valeur = trim($valeur);
    if ($valeur === '') {
        return '';
    }
    $sorte = documents_types_sorte($trou);
    if ($sorte === 'date' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $valeur)) {
        return date_longue($valeur, true);
    }
    if ($sorte === 'time' && preg_match('/^\d{2}:\d{2}$/', $valeur)) {
        return heure_courte($valeur);
    }
    return mb_substr($valeur, 0, 200);
}

/**
 * Le texte d'un modèle, prêt à afficher : échappé d'abord, puis les **gras**,
 * les paragraphes et les trous remplis (en gras). Un trou vide devient une
 * ligne de pointillés à compléter au stylo.
 */
function documents_types_en_html(string $texte, array $valeurs): string
{
    $html = e($texte);   // les accolades ne sont pas touchées par l'échappement
    $html = preg_replace('/\*\*(.+?)\*\*/s', '<strong>$1</strong>', $html);
    $html = preg_replace_callback(DOCUMENTS_TYPES_TROU, function (array $m) use ($valeurs): string {
        $valeur = $valeurs[$m[1]] ?? '';
        return $valeur !== '' ? '<strong>' . e($valeur) . '</strong>' : '<span class="a-completer"></span>';
    }, $html);

    $paragraphes = preg_split('/\R{2,}/', trim($html));
    return implode('', array_map(fn($p) => '<p>' . nl2br($p, false) . '</p>', $paragraphes));
}
