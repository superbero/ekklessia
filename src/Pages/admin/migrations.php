<?php
declare(strict_types=1);

// ============================================================
// Migrations de la base (admins) : voir celles qui sont passées,
// celles qui restent, et lancer celles qui restent.
// Le gardien a déjà vérifié que la personne est admin.
// ============================================================

if (champ('action') === 'lancer') {
    $passees = 0;
    try {
        // Dans l'ordre, une par une : on s'arrête à la première erreur,
        // les suivantes dépendent peut-être de celle qui a échoué
        foreach (migrations_en_attente() as $migration) {
            passer_migration($migration);
            $passees++;
        }
        message_flash($passees === 0 ? 'Aucune migration à passer.' : $passees . ' migration(s) passée(s).');
    } catch (Throwable $erreur) {
        message_flash(
            ($passees > 0 ? $passees . ' migration(s) passée(s), puis échec. ' : 'Échec. ')
            . $erreur->getMessage(),
            'erreur'
        );
    }
    rediriger('/migrations');
}

$passees = migrations_passees();

afficher_page('Migrations', 'admin/migrations', [
    'migrations' => array_map(fn($m) => $m + ['passee_le' => $passees[$m['nom']] ?? null], migrations_disponibles()),
    'en_attente' => count(migrations_en_attente()),
]);
