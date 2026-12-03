<?php
// Un dossier : chemin, sous-dossiers, fichiers, et les actions selon les droits.
// Partagé par « Église de Réveil » (/fichiers), l'onglet Fichiers des modules et Administration.
// Variables : $lieu (module, ou null pour « Église de Réveil »), $dossier (null = haut du dossier),
//             $chemin, $dossiers, $fichiers, $gestion, $admin, $seuil_mo, $ici, $modules (dossiers de modules),
//             $generes (fichiers fabriqués par les briques, qui apparaissent ici : ni supprimables,
//             ni renommables, ni déplaçables), $tous_dossiers ([id => chemin], pour « Déplacer vers… »)

$adresse_dossier = fn(?int $id) => fichiers_adresse($lieu, $id);
/**
 * Le petit menu « ⋯ » d'un fichier ou d'un dossier (ceux qui gèrent seulement) :
 * Renommer, Déplacer, Supprimer. Renommer et Déplacer se déplient dans le menu.
 */
$actions = function (string $sorte, array $element) use ($tous_dossiers, $lieu): string {
    $id = (int) $element['id'];
    $champs = fn(string $action) => champ_csrf()
        . '<input type="hidden" name="action" value="' . $action . '">'
        . '<input type="hidden" name="cible" value="' . $id . '">';

    // Où il peut aller : pas dans lui-même ni dans ses sous-dossiers (le serveur le vérifie aussi)
    $actuel = (int) ($sorte === 'dossier' ? $element['parent_id'] : $element['dossier_id']);
    $choix = $tous_dossiers;
    if ($sorte === 'dossier') {
        $le_sien = $tous_dossiers[$id] ?? '';
        $choix = array_filter($tous_dossiers, fn($chemin) => $chemin !== $le_sien && !str_starts_with($chemin, $le_sien . ' / '));
    }
    if (!$choix && $actuel === 0) {
        $deplacer = '<p class="aide">Aucun autre dossier où le mettre : crée d\'abord un dossier.</p>';
    } else {
        $options = '<option value="0">' . e($lieu['nom'] ?? 'Église de Réveil') . ' (tout en haut)</option>';
        foreach ($choix as $dossier_id => $chemin) {
            $options .= '<option value="' . (int) $dossier_id . '"' . ($dossier_id === $actuel ? ' selected' : '') . '>' . e($chemin) . '</option>';
        }
        $deplacer = '<form method="post">' . $champs($sorte === 'dossier' ? 'deplacer_dossier' : 'deplacer')
            . '<select name="dossier_cible" aria-label="Déplacer vers">' . $options . '</select>'
            . '<button class="bouton bouton-petit">Déplacer</button></form>';
    }

    $confirmation = $sorte === 'dossier'
        ? 'Supprimer le dossier « ' . $element['nom'] . ' » et TOUT ce qu\'il contient ?'
        : 'Supprimer « ' . $element['nom'] . ' » ?';

    // Le dossier qui accueille des fichiers fabriqués (ex. « Appels ») ne se supprime pas
    $supprimable = $sorte === 'fichier' || empty($element['automatique']);

    return '<details class="menu-points"><summary aria-label="Actions sur « ' . e($element['nom']) . ' »">⋮</summary>'
        . '<div class="menu-deroulant">'
        . '<details><summary>Renommer</summary><form method="post">' . $champs($sorte === 'dossier' ? 'renommer_dossier' : 'renommer')
        . '<input name="nom" value="' . e($element['nom']) . '" aria-label="Nouveau nom">'
        . '<button class="bouton bouton-petit">Renommer</button></form></details>'
        . '<details><summary>Déplacer</summary>' . $deplacer . '</details>'
        . ($supprimable
            ? '<form method="post" class="entree-seule" onsubmit="return confirm(' . e(json_encode($confirmation)) . ');">'
              . $champs($sorte === 'dossier' ? 'supprimer_dossier' : 'supprimer')
              . '<button class="entree-danger">Supprimer</button></form>'
            : '')
        . '</div></details>';
};
?>
<div class="tete-dossier">
<nav class="fil-dossiers" aria-label="Dossiers">
  <a href="/fichiers">Église de Réveil</a>
  <?php if ($lieu): ?> › <a href="<?= e($adresse_dossier(null)) ?>"><?= e($lieu['nom']) ?></a><?php endif; ?>
  <?php foreach ($chemin as $etape): ?> › <a href="<?= e($adresse_dossier((int) $etape['id'])) ?>"><?= e($etape['nom']) ?></a><?php endforeach; ?>
</nav>
<div class="outils-dossier">
  <?php if ($gestion): ?>
    <details class="ajouter-responsable aide-repliee">
      <summary>+ Nouveau dossier</summary>
      <form method="post" class="renommer-role">
        <?= champ_csrf() ?>
        <input type="hidden" name="action" value="creer_dossier">
        <input name="nom" maxlength="<?= FICHIERS_LONGUEUR_DOSSIER ?>" placeholder="Nom du dossier" aria-label="Nom du dossier">
        <button class="bouton bouton-petit">Créer</button>
      </form>
    </details>
  <?php endif; ?>

  <details class="ajouter-responsable aide-repliee">
    <summary>+ Déposer un fichier</summary>
    <?php /* data-depot-morceaux : ekklesia.js envoie les fichiers par morceaux de 5 Mo, avec une barre de progression */ ?>
    <form method="post" action="/fichiers/deposer" enctype="multipart/form-data" class="form-depot" data-depot-morceaux>
      <?= champ_csrf() ?>
      <input type="hidden" name="module_id" value="<?= (int) ($lieu['id'] ?? 0) ?>">
      <input type="hidden" name="dossier_id" value="<?= (int) ($dossier['id'] ?? 0) ?>">
      <input type="file" name="fichiers[]" multiple required>
      <button class="bouton bouton-petit">Déposer</button>
      <p class="aide">Tous les fichiers sont acceptés, sauf les programmes et les pages web.
        <?php if (!$admin): ?>Au-delà de <?= (int) $seuil_mo ?> Mo, un fichier reste invisible pour les autres jusqu'à l'accord d'un admin.<?php endif; ?></p>
      <div class="progression-depot" hidden></div>
    </form>
  </details>
</div>
</div>

<section class="carte carte-dossier">
  <ul class="liste liste-fichiers">
    <?php if ($dossier): ?>
      <li><a class="element-dossier" href="<?= e($adresse_dossier($dossier['parent_id'] !== null ? (int) $dossier['parent_id'] : null)) ?>"><?= icone('dossier') ?><span>..</span></a></li>
    <?php endif; ?>

    <?php foreach ($modules as $m): ?>
      <li>
        <a class="element-dossier" href="<?= e(fichiers_adresse($m)) ?>">
          <?= icone('dossier') ?><span><?= e($m['nom']) ?></span>
        </a>
        <span class="discret">dossier du module</span>
      </li>
    <?php endforeach; ?>

    <?php foreach ($dossiers as $d): ?>
      <li>
        <a class="element-dossier" href="<?= e($adresse_dossier((int) $d['id'])) ?>"><?= icone('dossier') ?><span><?= e($d['nom']) ?></span></a>
        <?php if ($gestion): ?><?= $actions('dossier', $d) ?><?php endif; ?>
      </li>
    <?php endforeach; ?>

    <?php foreach ($generes as $g): ?>
      <li>
        <span class="element-fichier">
          <a href="<?= e($g['adresse']) ?>"><?= e($g['nom']) ?></a>
          <?php if ($g['modifie_le']): ?><span class="discret">à jour au <?= e(date('d/m/Y', strtotime($g['modifie_le']))) ?></span><?php endif; ?>
        </span>
        <span class="actions-ligne"><a class="bouton-lien" href="<?= e($g['adresse']) ?>">Télécharger</a></span>
      </li>
    <?php endforeach; ?>

    <?php foreach ($fichiers as $f): ?>
      <li>
        <span class="element-fichier">
          <a href="/fichiers/ouvrir?id=<?= (int) $f['id'] ?>" target="_blank" rel="noopener"><?= e($f['nom']) ?></a>
          <span class="discret">
            <?= e(fichiers_taille_lisible((int) $f['taille'])) ?>
            <?php if ($f['deposant']): ?> · <?= e($f['deposant']) ?><?php endif; ?>
            · <?= e(date('d/m/Y', strtotime($f['depose_le']))) ?>
          </span>
          <?php if ($f['en_attente']): ?><span class="texte-attente">en attente de l'accord d'un admin</span><?php endif; ?>
        </span>
        <span class="actions-ligne">
          <a class="bouton-lien" href="/fichiers/ouvrir?id=<?= (int) $f['id'] ?>&amp;telecharger=1">Télécharger</a>
          <?php if ($gestion): ?><?= $actions('fichier', $f) ?><?php endif; ?>
        </span>
      </li>
    <?php endforeach; ?>

    <?php if (!$modules && !$dossiers && !$fichiers && !$generes): ?>
      <li><span class="discret">Ce dossier est vide.</span></li>
    <?php endif; ?>
  </ul>

</section>
