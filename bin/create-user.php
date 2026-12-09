<?php

declare(strict_types=1);

/*
 * Crée un compte du back office (Yann ou Anaé). Le mot de passe est saisi sans
 * s'afficher et n'est JAMAIS écrit dans le dépôt : seul son hash Argon2id est stocké.
 *
 *   php bin/create-user.php               crée le compte dans la base locale
 *   php bin/create-user.php --export      affiche l'INSERT à coller dans phpMyAdmin
 *                                         (production sans SSH). Ne pas enregistrer
 *                                         ce SQL dans un fichier du projet.
 */

use App\Core\Config;
use App\Core\Env;
use App\Models\User;

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

define('BASE_PATH', dirname(__DIR__));
require BASE_PATH . '/vendor/autoload.php';
Env::load(BASE_PATH . '/config/.env');
Config::set(require BASE_PATH . '/config/config.php');

$export = in_array('--export', $argv, true);

function ask(string $label, bool $hidden = false): string
{
    echo $label;
    if ($hidden && DIRECTORY_SEPARATOR === '/') {
        shell_exec('stty -echo');
        $value = (string) fgets(STDIN);
        shell_exec('stty echo');
        echo "\n";
    } else {
        $value = (string) fgets(STDIN);
    }

    return trim($value);
}

$email = User::normalizeEmail(ask('E-mail : '));
if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
    fwrite(STDERR, "E-mail invalide.\n");
    exit(1);
}
$name = ask('Prénom affiché (ex. Yann) : ');
if ($name === '' || mb_strlen($name) > 80) {
    fwrite(STDERR, "Prénom invalide.\n");
    exit(1);
}
$password = ask('Mot de passe (12 caractères minimum) : ', true);
if (mb_strlen($password) < 12) {
    fwrite(STDERR, "Mot de passe trop court.\n");
    exit(1);
}
if (ask('Mot de passe, une seconde fois : ', true) !== $password) {
    fwrite(STDERR, "Les deux saisies diffèrent.\n");
    exit(1);
}

if ($export) {
    $hash = password_hash($password, User::algo());
    $q = static fn (string $v): string => "'" . str_replace(['\\', "'"], ['\\\\', "\\'"], $v) . "'";
    echo "\n-- À coller dans phpMyAdmin (onglet SQL). Ne pas sauvegarder dans le projet.\n";
    echo 'INSERT INTO users (email, display_name, password_hash) VALUES (' . $q($email) . ', ' . $q($name) . ', ' . $q($hash) . ");\n";
    exit(0);
}

if (User::findByEmail($email) !== null) {
    fwrite(STDERR, "Un compte existe déjà avec cet e-mail.\n");
    exit(1);
}
User::create($email, $name, $password);
echo "Compte créé pour {$name} ({$email}).\n";
