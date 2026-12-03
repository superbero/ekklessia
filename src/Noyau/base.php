<?php
declare(strict_types=1);

/**
 * Renvoie la connexion à la base de données.
 *
 * La connexion est créée au premier appel puis réutilisée :
 * ouvrir une connexion MySQL coûte du temps, inutile d'en ouvrir
 * une nouvelle à chaque requête de la même page.
 *
 * Utilisation :
 *   $req = base()->prepare('SELECT * FROM membres WHERE email = ?');
 *   $req->execute([$email]);
 */
function base(): PDO
{
    static $pdo = null;

    if ($pdo === null) {
        $c = require RACINE . '/config/db.php';

        // utf8mb4 = le vrai UTF-8 complet de MySQL (accents ET émojis).
        // Le simple « utf8 » de MySQL ne gère pas les émojis.
        // Le port change selon l'endroit : 3306 chez Infomaniak, 8889 avec MAMP sur le Mac.
        $port = $c['port'] ?? 3306;
        $dsn = "mysql:host={$c['hote']};port={$port};dbname={$c['base']};charset=utf8mb4";

        $pdo = new PDO($dsn, $c['utilisateur'], $c['mot_de_passe'], [
            // Une erreur SQL lève une exception au lieu d'échouer en silence (leçon n°3)
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            // Les résultats arrivent sous forme ['prenom' => 'Marie', ...]
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            // Vraies requêtes préparées côté MySQL, pas simulées par PHP
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);

        // Les dates enregistrées par MySQL (NOW(), CURRENT_TIMESTAMP)
        // seront à l'heure de Paris, comme celles de PHP.
        // On envoie le décalage calculé par PHP (+01:00 l'hiver, +02:00 l'été)
        // et pas le nom 'Europe/Paris' : tous les serveurs MySQL ne connaissent
        // pas les noms de fuseaux (celui de MAMP, par exemple, les refuse).
        $req = $pdo->prepare('SET time_zone = ?');
        $req->execute([date('P')]);
    }

    return $pdo;
}
