<?php

/** Shared setup for the server scripts. Never prints configuration values. */

declare(strict_types=1);

// Servers often hide PHP errors, which would make a script fail silently.
// Only the message is printed: a stack trace could show connection details.
set_exception_handler(function (Throwable $e): never {
    fwrite(STDERR, 'Stopped by an error: ' . $e->getMessage() . "\n");
    exit(1);
});

function stop(string $message): never
{
    fwrite(STDERR, $message . "\n");
    exit(1);
}

function readConfig(string $joomla): JConfig
{
    if ($joomla === '' || !is_file("$joomla/configuration.php")) {
        stop('Give the path of the Joomla installation.');
    }

    defined('_JEXEC') || define('_JEXEC', 1);
    require_once "$joomla/configuration.php";

    return new JConfig();
}

function connect(JConfig $config, bool $readOnly): mysqli
{
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

    try {
        $db = new mysqli($config->host, $config->user, $config->password, $config->db);
    } catch (mysqli_sql_exception) {
        stop('Cannot connect to the database.');
    }

    $db->set_charset('utf8mb4');

    if ($readOnly) {
        $db->query('SET SESSION TRANSACTION READ ONLY');
    }

    return $db;
}

/** Replace the literal table prefix in a query with Joomla's #__ placeholder. */
function toPlaceholder(string $query, string $prefix): string
{
    // Table names only: the prefix followed by a letter or digit, at the start of a word.
    return preg_replace('/\b' . preg_quote($prefix, '/') . '(?=[a-z0-9])/i', '#__', $query);
}
