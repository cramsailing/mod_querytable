<?php

/**
 * Convert ARI Data Tables modules to mod_querytable, or roll the change back.
 *
 * Run on the server, from a copy of this repository's scripts/ folder, with
 * mod_querytable installed. Every command needs --database=NAME.
 *
 *   php convert.php /path/to/joomla --database=NAME                      dry run, all modules
 *   php convert.php /path/to/joomla --database=NAME --only=12            dry run, listed modules
 *   php convert.php /path/to/joomla --database=NAME --only=12 --apply    change them
 *   php convert.php /path/to/joomla --database=NAME --rollback=FILE      dry run of a rollback
 *   php convert.php /path/to/joomla --database=NAME --rollback=FILE --apply
 *
 * Original rows are saved to ~/querytable-backups/ before any change.
 * A rollback also discards edits made to those modules after conversion.
 * Clear the Joomla cache afterwards.
 */

declare(strict_types=1);

require __DIR__ . '/lib/bootstrap.php';
require __DIR__ . '/lib/guard.php';

const OLD = 'mod_aridatatables';
const NEW_TYPE = 'mod_querytable';

$args  = array_slice($argv, 1);
$path  = rtrim((string) array_shift($args), '/');
$apply = false;
$only  = null;
$undo  = null;
$named = null;

foreach ($args as $arg) {
    if ($arg === '--apply') {
        $apply = true;
    } elseif (preg_match('/^--only=(\d+(,\d+)*)$/', $arg, $m)) {
        $only = array_map('intval', explode(',', $m[1]));
    } elseif (str_starts_with($arg, '--database=')) {
        $named = substr($arg, 11);
    } elseif (str_starts_with($arg, '--rollback=')) {
        $undo = substr($arg, 11);
    } else {
        stop("Unknown argument: $arg");
    }
}

$config  = readConfig($path);
$refusal = querytableRefusal($config->db, $named);

if ($refusal !== null) {
    stop("Refusing to run. $refusal");
}

echo "Database: {$config->db}" . ($apply ? ", applying changes\n" : ", dry run\n");
$db = connect($config, !$apply);
$prefix = $config->dbprefix;

foreach (['UnsafeQueryException', 'QueryGuard'] as $class) {
    require "$path/modules/mod_querytable/src/Sql/$class.php";
}

$installed = $db->query("SELECT COUNT(*) FROM {$prefix}extensions WHERE type = 'module' AND element = '" . NEW_TYPE . "' AND enabled = 1 AND state = 0")->fetch_row()[0];

if (!$installed) {
    stop(NEW_TYPE . ' is not installed and enabled.');
}

$write = function (array $changes, string $from) use ($db, $prefix): void {
    // Prepared here because a dry run's read-only session cannot prepare an UPDATE.
    $update = $db->prepare("UPDATE {$prefix}modules SET module = ?, params = ? WHERE id = ? AND module = ?");
    $db->begin_transaction();

    foreach ($changes as $c) {
        $update->bind_param('ssis', $c['module'], $c['params'], $c['id'], $from);
        $update->execute();

        if ($update->affected_rows !== 1) {
            $db->rollback();
            stop("Module {$c['id']} did not update. Nothing was changed.");
        }
    }

    $db->commit();
};

if ($undo !== null) {
    $saved = json_decode((string) @file_get_contents($undo), true);

    if (!is_array($saved) || ($saved['database'] ?? '') !== $config->db) {
        stop('That is not a backup file for this database.');
    }

    $rows = array_values(array_filter($saved['modules'], fn ($r) => $only === null || in_array((int) $r['id'], $only, true)));

    foreach ($rows as $r) {
        echo "restore {$r['id']} {$r['title']} -> {$r['module']}\n";
    }

    if ($apply) {
        $write($rows, NEW_TYPE);
    }

    echo count($rows) . ($apply ? " restored.\n" : " would be restored (dry run).\n");
    exit(0);
}

$changes  = [];
$original = [];
$found    = $db->query("SELECT id, title, module, params FROM {$prefix}modules WHERE module = '" . OLD . "' ORDER BY id");

foreach ($found->fetch_all(MYSQLI_ASSOC) as $row) {
    if ($only !== null && !in_array((int) $row['id'], $only, true)) {
        continue;
    }

    $old = json_decode($row['params'], true) ?: [];
    $sql = trim((string) ($old['source_sql_query'] ?? ''));

    if ($sql === '' || ($old['source'] ?? '') !== 'source_sql' || ($old['source_sql_connection'] ?? '') !== 'joomla') {
        echo "skip    {$row['id']} {$row['title']}: no SQL query on the Joomla database\n";
        continue;
    }

    $sql = toPlaceholder($sql, $prefix);

    try {
        Querytable\Module\Querytable\Site\Sql\QueryGuard::clean($sql);
    } catch (InvalidArgumentException $e) {
        stop("Module {$row['id']}: query rejected ({$e->getMessage()}). Nothing was changed.");
    }

    $length = (int) ($old['widget_datatable_iDisplayLength'] ?? 10);
    $params = [
        'query'       => $sql,
        'page_length' => (string) (in_array($length, [10, 25, 50, 100], true) ? $length : 10),
        'search'      => (string) (int) ($old['widget_datatable_bFilter'] ?? 1),
    ];

    // Standard Joomla display settings carry over unchanged.
    foreach (['moduleclass_sfx', 'module_tag', 'bootstrap_size', 'header_tag', 'header_class', 'style'] as $key) {
        if (isset($old[$key])) {
            $params[$key] = $old[$key];
        }
    }

    echo "convert {$row['id']} {$row['title']}: {$params['page_length']} rows, search " . ($params['search'] ? 'on' : 'off') . "\n";
    $original[] = $row;
    $changes[]  = ['id' => (int) $row['id'], 'module' => NEW_TYPE, 'params' => json_encode($params, JSON_THROW_ON_ERROR)];
}

if (!$changes) {
    echo "Nothing to convert.\n";
    exit(0);
}

if (!$apply) {
    echo count($changes) . " would be converted (dry run).\n";
    exit(0);
}

$dir = getenv('HOME') . '/querytable-backups';

if (!is_dir($dir) && !mkdir($dir, 0700)) {
    stop('Cannot create the backup folder. Nothing was changed.');
}

$file = $dir . '/modules-' . $config->db . '-' . date('Ymd-His') . '.json';
umask(0077);
$json = json_encode(['database' => $config->db, 'modules' => $original], JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR);

if (file_exists($file) || file_put_contents($file, $json) !== strlen($json)) {
    stop('Cannot save the backup. Nothing was changed.');
}

echo "originals saved to $file\n";
$write($changes, OLD);
echo count($changes) . " converted. Now clear the Joomla caches.\n";
