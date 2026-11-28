<?php

/**
 * Read-only check to run AFTER converting.
 *
 *   php verify-conversion.php /path/to/joomla /path/to/backup.json --database=NAME
 *
 * For every module saved in the backup: is it now a mod_querytable module with
 * the same page size and search setting, and does its query return exactly what
 * the original ARI query returns? Prints counts only.
 */

declare(strict_types=1);

require __DIR__ . '/lib/bootstrap.php';
require __DIR__ . '/lib/guard.php';

$joomla = rtrim($argv[1] ?? '', '/');
$config = readConfig($joomla);
$named  = str_starts_with($argv[3] ?? '', '--database=') ? substr($argv[3], 11) : null;

if (($refusal = querytableRefusal($config->db, $named)) !== null) {
    stop("Refusing to run. $refusal");
}

$saved  = json_decode((string) @file_get_contents($argv[2] ?? ''), true);

if (!is_array($saved) || ($saved['database'] ?? '') !== $config->db) {
    stop('Give a backup file made by convert.php for this database.');
}

foreach (['UnsafeQueryException', 'QueryGuard'] as $class) {
    $file = "$joomla/modules/mod_querytable/src/Sql/$class.php";
    is_file($file) || stop('mod_querytable is not installed.');
    require $file;
}

$db       = connect($config, true);
$prefix   = $config->dbprefix;
$problems = 0;

echo "Database: {$config->db} (read only)\n\n";

foreach ($saved['modules'] as $original) {
    $id    = (int) $original['id'];
    $old   = json_decode($original['params'], true);
    $now   = $db->query("SELECT module, params FROM {$prefix}modules WHERE id = $id")->fetch_assoc();
    $new   = json_decode($now['params'] ?? '', true) ?: [];
    $notes = [];

    if (($now['module'] ?? '') !== 'mod_querytable') {
        $notes[] = 'not converted';
    } else {
        if ((int) ($new['page_length'] ?? 0) !== (in_array($length = (int) ($old['widget_datatable_iDisplayLength'] ?? 10), [10, 25, 50, 100], true) ? $length : 10)) {
            $notes[] = 'rows per page differs';
        }

        if ((int) ($new['search'] ?? -1) !== (int) ($old['widget_datatable_bFilter'] ?? 1)) {
            $notes[] = 'search setting differs';
        }

        try {
            $cleaned = Querytable\Module\Querytable\Site\Sql\QueryGuard::clean((string) ($new['query'] ?? ''));
            $before  = $db->query($old['source_sql_query'])->fetch_all(MYSQLI_ASSOC);
            $after   = $db->query(str_replace('#__', $prefix, $cleaned))->fetch_all(MYSQLI_ASSOC);

            if ($before !== $after) {
                $notes[] = 'results differ (' . count($after) . ' rows, original ' . count($before) . ')';
            }
        } catch (InvalidArgumentException | mysqli_sql_exception $e) {
            $notes[] = $e->getMessage();
        }
    }

    $problems += $notes ? 1 : 0;
    echo "$id {$original['title']}: " . ($notes ? 'PROBLEM: ' . implode('; ', $notes) : 'ok, ' . count($before) . ' rows') . "\n";
}

echo "\n" . count($saved['modules']) . " modules checked; $problems with problems.\n";
exit($problems ? 1 : 0);
