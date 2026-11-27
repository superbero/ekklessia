<?php
// ============================================================
// La mise en page commune des emails. Les messageries ignorent souvent les
// feuilles de style : tout est écrit directement sur les balises (styles « en ligne »),
// avec un tableau pour centrer, comme le veulent les vieilles messageries.
// Variables : $sujet, $contenu (HTML déjà échappé par le template de l'email),
//             $lien_desinscription (newsletter seulement, sinon null)
// ============================================================
$eglise = reglage('eglise', []);
?>
<!doctype html>
<html lang="fr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($sujet) ?></title>
</head>
<body style="margin:0;padding:0;background:#f5f4f2;font-family:Arial,Helvetica,sans-serif;color:#1f1a17;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f5f4f2;">
  <tr><td align="center" style="padding:24px 12px;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;background:#ffffff;border:1px solid #e3dfdb;border-radius:8px;">
      <tr><td style="padding:20px 28px;border-bottom:3px solid #f39150;">
        <span style="font-size:15px;font-weight:bold;letter-spacing:2px;text-transform:uppercase;"><?= e($eglise['nom'] ?? '') ?></span>
        <span style="font-size:13px;color:#6b635d;"> · <?= e(APP_NOM) ?></span>
      </td></tr>
      <tr><td style="padding:28px;font-size:16px;line-height:1.6;">
        <?= $contenu /* déjà échappé par le template de l'email */ ?>
      </td></tr>
      <tr><td style="padding:16px 28px;border-top:1px solid #e3dfdb;font-size:12px;line-height:1.5;color:#6b635d;">
        <?php if ($lien_desinscription ?? null): ?>
        Tu reçois cet email parce que tu t'es abonné(e) aux nouveaux articles du blog de <?= e($eglise['nom_dans_une_phrase'] ?? '') ?>.
        <a href="<?= e($lien_desinscription) ?>" style="color:#6b635d;">Se désinscrire</a><br>
        <?php else: ?>
        Cet email t'a été envoyé par <?= e(APP_NOM) ?>, l'espace membres de <?= e(($eglise['nom_dans_une_phrase'] ?? '') . ' (' . ($eglise['ville'] ?? '') . ')') ?>.<br>
        <?php endif; ?>
        <?= e(($eglise['adresse'] ?? '') . ', ' . ($eglise['code_postal_ville'] ?? '')) ?>
      </td></tr>
    </table>
  </td></tr>
</table>
</body>
</html>
