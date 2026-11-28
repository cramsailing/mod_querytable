<?php

/**
 * Read-only check to run BEFORE converting.
 *
 *   php preflight.php /path/to/joomla --database=NAME [--queries=DIR]
 *
 * For every ARI module with a query: is it accepted by QueryGuard, and does it
 * give the same result after cleaning and the prefix change? With --queries, it
 * also reports queries that differ from the copies in DIR (files named
 * <module id>-anything.sql). Needs this repository's scripts/ and src/ together.
 */

declare(strict_types=1);

require __DIR__ . '/lib/bootstrap.php';
require __DIR__ . '/lib/guard.php';

$joomla  = '';
$named   = null;
$queries = null;

foreach (array_slice($argv, 1) as $arg) {
    if (str_starts_with($arg, '--database=')) {
        $named = substr($arg, 11);
    } elseif (str_starts_with($arg, '--queries=')) {
        $queries = rtrim(substr($arg, 10), '/');
    } elseif ($joomla === '' && !str_starts_with($arg, '--')) {
        $joomla = rtrim($arg, '/');
    } else {
        stop("Unknown argument: $arg");
    }
}

$config  = readConfig($joomla);
$refusal = querytableRefusal($config->db, $named);

if ($refusal !== null) {
    stop("Refusing to run. $refusal");
}

if ($queries !== null && !glob("$queries/*.sql")) {
    stop('No .sql files in the --queries folder.');
}

$repo = dirname(__DIR__);

require "$repo/src/mod_querytable/src/Sql/UnsafeQueryException.php";
require "$repo/src/mod_querytable/src/Sql/QueryGuard.php";

$db     = connect($config, true);
$prefix = $config->dbprefix;
$tested = [];

foreach ($queries === null ? [] : glob("$queries/*.sql") as $file) {
    $tested[(int) basename($file)] = file_get_contents($file);
}

$normalise = fn (string $q): string => trim(str_replace("\r\n", "\n", $q));
$problems  = 0;
$changed   = 0;
$seen      = [];

echo "Database: {$config->db} (read only)\n\n";

$modules = $db->query("SELECT id, title, params FROM {$prefix}modules WHERE module = 'mod_aridatatables' ORDER BY id");

foreach ($modules->fetch_all(MYSQLI_ASSOC) as $module) {
    $id    = (int) $module['id'];
    $query = trim((string) (json_decode($module['params'], true)['source_sql_query'] ?? ''));

    if ($query === '') {
        echo "$id {$module['title']}: no query, will be skipped\n";
        continue;
    }

    $seen[] = $id;
    $notes  = [];

    try {
        $cleaned = Querytable\Module\Querytable\Site\Sql\QueryGuard::clean(toPlaceholder($query, $prefix));
        $before  = $db->query($query)->fetch_all(MYSQLI_ASSOC);
        $after   = $db->query(str_replace('#__', $prefix, $cleaned))->fetch_all(MYSQLI_ASSOC);

        if ($before !== $after) {
            $notes[] = 'PROBLEM: results differ after cleaning';
            $problems++;
        }

        $notes[] = count($before) . ' rows';
    } catch (InvalidArgumentException | mysqli_sql_exception $e) {
        $notes[] = 'PROBLEM: ' . $e->getMessage();
        $problems++;
    }

    if ($queries !== null && (!isset($tested[$id]) || $normalise(toPlaceholder($tested[$id], $prefix)) !== $normalise(toPlaceholder($query, $prefix)))) {
        $notes[] = isset($tested[$id]) ? 'CHANGED since the tested copy' : 'NEW, no tested copy';
        $changed++;
    }

    echo "$id {$module['title']}: " . implode(', ', $notes) . "\n";
}

$missing = array_diff(array_keys($tested), $seen);

if ($missing) {
    echo "\nTested queries with no ARI module here: " . implode(', ', $missing) . "\n";
}

echo "\n" . count($seen) . " modules with a query; $problems problems; $changed changed or new.\n";
exit($problems ? 1 : 0);
