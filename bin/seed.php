<?php

declare(strict_types=1);

/*
 * Insère le contenu de départ (database/seeds/content.php).
 *
 *   php bin/seed.php            exécute sur la base locale
 *   php bin/seed.php --export   écrit le SQL équivalent pour phpMyAdmin (production sans SSH)
 *
 * Rejouable sans risque : rien n'est écrasé. Chaque insertion vérifie d'abord que la
 * donnée n'existe pas (INSERT IGNORE / NOT EXISTS). Un texte modifié dans le BO n'est
 * donc jamais remplacé par le texte d'origine.
 * Les langues viennent de config('langs') : une traduction d'une langue absente de la
 * config est ignorée.
 */

use App\Core\Config;
use App\Core\Database;
use App\Core\Env;

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

define('BASE_PATH', dirname(__DIR__));
require BASE_PATH . '/vendor/autoload.php';

Env::load(BASE_PATH . '/config/.env');
Config::set(require BASE_PATH . '/config/config.php');

$export = in_array('--export', $argv, true);
$langs = array_keys((array) Config::get('langs'));
$data = require BASE_PATH . '/database/seeds/content.php';
$sectionsConfig = (require BASE_PATH . '/config/sections.php')['sections'];

/** @var list<array{0: string, 1: list<mixed>}> $statements */
$statements = [];
$add = function (string $sql, array $params = []) use (&$statements): void {
    $statements[] = [$sql, $params];
};

// Réglages
foreach ($data['settings'] as $name => $value) {
    $add('INSERT IGNORE INTO settings (name, value) VALUES (?, ?)', [$name, $value]);
}

// Catégories (+ nom et slug en français)
foreach ($data['categories'] as [$code, $position, $name, $slug]) {
    $add('INSERT IGNORE INTO categories (code, position) VALUES (?, ?)', [$code, $position]);
    $add(
        "INSERT IGNORE INTO category_translations (category_id, lang, name, slug)
         SELECT id, 'fr', ?, ? FROM categories WHERE code = ?",
        [$name, $slug, $code],
    );
}

// Sections : une ligne par bloc déclaré, puis les textes de chaque langue configurée
foreach ($sectionsConfig as $code => $def) {
    $add('INSERT IGNORE INTO sections (code, page) VALUES (?, ?)', [$code, $def['page']]);
    foreach ($data['sections'][$code] ?? [] as $lang => $fields) {
        if (!in_array($lang, $langs, true)) {
            continue;
        }
        $add(
            'INSERT IGNORE INTO section_translations (section_id, lang, content)
             SELECT id, ?, ? FROM sections WHERE code = ?',
            [$lang, json_encode($fields, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), $code],
        );
    }
}

// Projets : créés seulement si leur slug français n'existe pas encore.
// ROW_COUNT() = nombre de lignes insérées par l'instruction précédente (0 si déjà présent).
foreach ($data['projects'] as [$position, $status, $slug, $label, $title, $summary]) {
    $add(
        "INSERT INTO projects (status, position)
         SELECT ?, ? FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM project_translations WHERE lang = 'fr' AND slug = ?)",
        [$status, $position, $slug],
    );
    $add(
        "INSERT INTO project_translations (project_id, lang, slug, category_label, title, summary)
         SELECT LAST_INSERT_ID(), 'fr', ?, ?, ?, ? FROM DUAL WHERE ROW_COUNT() > 0",
        [$slug, $label, $title, $summary],
    );
}

if ($export) {
    // Valeurs échappées pour MySQL/MariaDB (mode par défaut : antislash comme échappement).
    $quote = static fn (mixed $v): string => match (true) {
        $v === null => 'NULL',
        is_int($v) => (string) $v,
        default => "'" . str_replace(['\\', "'", "\0"], ['\\\\', "\\'", '\\0'], (string) $v) . "'",
    };
    echo "-- Contenu de départ, généré le " . date('Y-m-d H:i') . " par bin/seed.php --export\nSET NAMES utf8mb4;\n\n";
    foreach ($statements as [$sql, $params]) {
        $i = 0;
        echo preg_replace_callback('/\?/', function () use (&$i, $params, $quote) {
            return $quote($params[$i++] ?? null);
        }, $sql), ";\n";
    }
    exit(0);
}

$pdo = Database::pdo();
$pdo->beginTransaction();
try {
    foreach ($statements as [$sql, $params]) {
        Database::query($sql, $params);
    }
    $pdo->commit();
} catch (Throwable $e) {
    $pdo->rollBack();
    fwrite(STDERR, 'Échec : ' . $e->getMessage() . "\n");
    exit(1);
}
echo count($statements) . " instructions exécutées (les données déjà présentes ont été laissées intactes).\n";
