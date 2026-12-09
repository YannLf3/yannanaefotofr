<?php

declare(strict_types=1);

/*
 * Front controller : SEUL fichier PHP accessible par URL.
 * .htaccess redirige ici toute requête qui ne vise pas un fichier réel de public/.
 */

// Serveur de dev intégré (php -S) : laisser servir directement les fichiers existants.
if (PHP_SAPI === 'cli-server') {
    $file = __DIR__ . (string) parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH);
    if ($file !== __FILE__ && is_file($file)) {
        return false;
    }
}

define('BASE_PATH', dirname(__DIR__));

require BASE_PATH . '/vendor/autoload.php';

App\Core\App::boot(BASE_PATH)->run();
