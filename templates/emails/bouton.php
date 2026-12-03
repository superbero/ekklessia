<?php
// Un bouton dans un email (blanc, écriture et bordure orange, comme sur le site).
// Variables : $lien, $texte
?>
<p style="margin:24px 0;"><a href="<?= e($lien) ?>" style="display:inline-block;padding:12px 22px;border:2px solid #f39150;border-radius:6px;background:#ffffff;color:#a34a12;font-weight:bold;text-decoration:none;"><?= e($texte) ?></a></p>
