<?php
declare(strict_types=1);

$titre_page = 'WhatsApp — Équipe';

$module = module_par_slug((string) reglage('service_louange', ''));
if ($module === null) {
    $req = base()->prepare(
        "SELECT m.id, m.nom, m.slug FROM modules m
         JOIN module_briques b ON b.module_id = m.id AND b.brique = 'planning'
         JOIN module_membres mm ON mm.module_id = m.id
         WHERE mm.membre_id = ? AND mm.statut = 'accepte' AND m.type = 'service'
         ORDER BY m.ordre"
    );
    $req->execute([$membre['id']]);
    $modules = $req->fetchAll();
    if (empty($modules)) {
        afficher_page('WhatsApp', 'planning/whatsapp', [
            'membre' => $membre,
            'erreur' => 'Vous ne faites partie d’aucun service avec Planning.',
        ]);
        return;
    }
    $module = $modules[0];
}

$moduleId = (int) $module['id'];

$req = base()->prepare(
    'SELECT * FROM cultes
     WHERE ' . planning_sql_fin() . ' > ?
     ORDER BY date_culte, heure_debut
     LIMIT 10'
);
$req->execute([date('Y-m-d H:i:s')]);
$cultes = $req->fetchAll();

$culteDonnees = [];
foreach ($cultes as $culte) {
    $culteId = (int) $culte['id'];
    $grille = planning_grille($moduleId, [$culteId])[$culteId] ?? [];

    $postesDonnees = [];
    foreach (planning_postes($moduleId) as $poste) {
        $posteId = (int) $poste['id'];
        $case = $grille[$posteId] ?? ['affectes' => [], 'inutile' => false, 'refus' => []];

        $personnes = [];
        foreach ($case['affectes'] as $pers) {
            $membreId = (int) $pers['id'];
            $reqTel = base()->prepare('SELECT telephone FROM membres WHERE id = ?');
            $reqTel->execute([$membreId]);
            $tel = $reqTel->fetchColumn();

            $personnes[] = [
                'id' => $membreId,
                'prenom' => $pers['prenom'],
                'nom' => $pers['nom'],
                'telephone' => $tel ?: '',
                'lien_whatsapp' => $tel ? 'https://wa.me/' . preg_replace('/[^0-9]/', '', $tel) . '?text=' . urlencode('Bonjour ' . $pers['prenom'] . ', tu es programmé(e) au ' . $module['nom'] . ' le ' . date('d/m/Y', strtotime($culte['date_culte'])) . '. Merci !') : '',
            ];
        }

        $postesDonnees[] = [
            'poste' => $poste['nom'],
            'inutile' => $case['inutile'],
            'refus' => $case['refus'],
            'personnes' => $personnes,
        ];
    }

    $culteDonnees[] = [
        'id' => $culteId,
        'date' => $culte['date_culte'],
        'heure' => $culte['heure_debut'],
        'titre' => $culte['titre'] ?: 'Culte',
        'postes' => $postesDonnees,
    ];
}

$messageGroupe = $module['nom'] . ' — Prochain culte le ' . date('d/m/Y', strtotime($cultes[0]['date_culte'])) . ' à ' . substr($cultes[0]['heure_debut'], 0, 5) . '.\n\n';
foreach ($culteDonnees[0]['postes'] ?? [] as $posteData) {
    if ($posteData['inutile']) continue;
    $noms = array_map(fn($p) => $p['prenom'] . ' ' . $p['nom'], $posteData['personnes']);
    $messageGroupe .= $posteData['poste'] . ' : ' . (empty($noms) ? 'à pourvoir' : implode(', ', $noms)) . "\n";
}
$messageGroupe .= "\nMerci à tous !";?>
<?php echo render_haut_titre($titre_page); ?>

<div class="module-tete">
    <h1>WhatsApp — <?= e($module['nom']) ?></h1>
    <nav class="onglets">
        <a class="actif">Équipe</a>
    </nav>
</div>

<?php if (empty($culteDonnees)) : ?>
    <div class="carte">
        <p class="aide">Aucun culte à venir dans les 30 jours.</p>
    </div>
<?php else : ?>
    <div class="carte">
        <h2>Message de groupe (à copier-coller)</h2>
        <div class="message-groupe"><?= e($messageGroupe) ?></div>
        <p class="aide">Sélectionnez le texte ci-dessus et copiez-le dans WhatsApp.</p>
    </div>

    <?php foreach ($culteDonnees as $culteData) : ?>
        <div class="carte">
            <h2><?= e($culteData['titre']) ?> — <?= date('d/m/Y', strtotime($culteData['date'])) ?> à <?= substr($culteData['heure'], 0, 5) ?></h2>

            <table class="table-stats">
                <thead>
                <tr>
                    <th>Poste</th>
                    <th>Personne(s)</th>
                    <th>Téléphone</th>
                    <th>WhatsApp</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($culteData['postes'] as $posteData) : ?>
                    <?php if ($posteData['inutile']) continue; ?>
                    <tr>
                        <td><strong><?= e($posteData['poste']) ?></strong>
                            <?php if (!empty($posteData['refus'])) : ?>
                                <span class="discret"> (refus: <?= implode(', ', $posteData['refus']) ?>)</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if (empty($posteData['personnes'])) : ?>
                                <span class="discret">à pourvoir</span>
                            <?php else : ?>
                                <?php foreach ($posteData['personnes'] as $pers) : ?>
                                    <?= e($pers['prenom'] . ' ' . $pers['nom']) ?><br>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php foreach ($posteData['personnes'] as $pers) : ?>
                                <?= e($pers['telephone'] ?: '—') ?><br>
                            <?php endforeach; ?>
                        </td>
                        <td>
                            <?php foreach ($posteData['personnes'] as $pers) : ?>
                                <?php if ($pers['lien_whatsapp']) : ?>
                                    <a href="<?= e($pers['lien_whatsapp']) ?>" class="bouton bouton-petit">💬 <?= e($pers['prenom']) ?></a>
                                <?php else : ?>
                                    <span class="discret">—</span><br>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endforeach; ?>
<?php endif; ?>

<?php echo bas_haut(); ?>
