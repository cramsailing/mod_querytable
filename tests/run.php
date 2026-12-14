<?php

/**
 * Tests that need only PHP: php tests/run.php
 */

declare(strict_types=1);

define('_JEXEC', 1);
$root = dirname(__DIR__);
require $root . '/src/mod_querytable/src/Sql/UnsafeQueryException.php';
require $root . '/src/mod_querytable/src/Sql/QueryGuard.php';

use Querytable\Module\Querytable\Site\Sql\QueryGuard;
use Querytable\Module\Querytable\Site\Sql\UnsafeQueryException;

$passed = 0;
$failed = [];
$check  = function (bool $ok, string $name) use (&$passed, &$failed): void {
    $ok ? $passed++ : $failed[] = $name;
};

// Realistic multi-line queries must be accepted, before and after the prefix change.
$files = glob($root . '/tests/queries/*.sql');
$check(count($files) === 2, 'there are 2 sample queries, found ' . count($files));

foreach ($files as $file) {
    foreach (['original' => file_get_contents($file), 'prefixed' => str_replace('abc_', '#__', file_get_contents($file))] as $kind => $query) {
        try {
            $clean = QueryGuard::clean($query);
            $check(preg_match('/^SELECT\b/i', $clean) === 1 && !str_ends_with($clean, ';'), basename($file) . " $kind is cleaned");

            // Quoted text must come through untouched, including the " --- " separator.
            preg_match_all('/"[^"\n]*"|\'[^\'\n]*\'/', preg_replace('/^\s*--\s.*$/m', '', $query), $strings);
            $missing = array_filter($strings[0], fn ($s) => !str_contains($clean, $s));
            $check(!$missing, basename($file) . " $kind keeps its quoted text");
            $check(!preg_match('/^\s*--\s/m', $clean), basename($file) . " $kind has no comment lines left");
        } catch (UnsafeQueryException $e) {
            $check(false, basename($file) . " $kind rejected: " . $e->getMessage());
        }
    }
}

// Accepted, with the exact result.
$accepted = [
    'plain'                        => ['SELECT 1', 'SELECT 1'],
    'lower case and semicolon'     => ["  select 1 ;  ", 'select 1'],
    'comment after semicolon'      => ["SELECT 1; -- done", 'SELECT 1'],
    'leading comment'              => ["/* note */ SELECT 1", 'SELECT 1'],
    'semicolon inside string'      => ["SELECT 'a;b' AS x", "SELECT 'a;b' AS x"],
    'comment marks inside string'  => ["SELECT '-- /* # */' AS x", "SELECT '-- /* # */' AS x"],
    'keyword inside string'        => ['SELECT "INTO OUTFILE sleep(1)" AS x', 'SELECT "INTO OUTFILE sleep(1)" AS x'],
    'doubled quote'                => ["SELECT 'it''s; fine' AS x", "SELECT 'it''s; fine' AS x"],
    'escaped quote'                => ["SELECT 'it\\'s; fine' AS x", "SELECT 'it\\'s; fine' AS x"],
    'table prefix'                 => ['SELECT * FROM #__modules', 'SELECT * FROM #__modules'],
    'double minus is arithmetic'   => ['SELECT 1--1', 'SELECT 1--1'],
    'apostrophe in a comment'      => ["SELECT 1 -- the owner's list\n, 2", "SELECT 1  \n, 2"],
    'column named like a function' => ['SELECT sleep_hours FROM t', 'SELECT sleep_hours FROM t'],
];

foreach ($accepted as $name => [$input, $expected]) {
    try {
        $actual = QueryGuard::clean($input);
        $check($actual === $expected, "$name: got " . var_export($actual, true));
    } catch (UnsafeQueryException $e) {
        $check(false, "$name rejected: " . $e->getMessage());
    }
}

$rejected = [
    'empty'                      => '',
    'only a comment'             => '-- nothing',
    'only a semicolon'           => ';',
    'update'                     => 'UPDATE t SET a = 1',
    'delete'                     => 'DELETE FROM t',
    'drop'                       => 'DROP TABLE t',
    'with'                       => 'WITH a AS (SELECT 1) SELECT * FROM a',
    'looks like select'          => 'SELECTX 1',
    'two statements'             => 'SELECT 1; DELETE FROM t',
    'two semicolons'             => 'SELECT 1;;',
    'second after comment'       => "SELECT 1; /* x */ DROP TABLE t",
    'comment hides first word'   => "-- SELECT\nDELETE FROM t",
    'outfile'                    => "SELECT * FROM t INTO OUTFILE '/tmp/x'",
    'dumpfile'                   => "SELECT 1 INTO DUMPFILE '/tmp/x'",
    'into variable'              => 'SELECT 1 INTO @a',
    'into split by comment'      => "SELECT 1 INTO/**/OUTFILE '/tmp/x'",
    'for update'                 => 'SELECT * FROM t FOR  UPDATE',
    'share lock'                 => 'SELECT * FROM t LOCK IN SHARE MODE',
    'assignment'                 => 'SELECT @a := 1',
    'load_file'                  => "SELECT LOAD_FILE('/etc/passwd')",
    'sleep'                      => 'SELECT sleep (5)',
    'backtick sleep'             => 'SELECT `sleep`(5)',
    'benchmark'                  => 'SELECT BENCHMARK(1000000, MD5(1))',
    'lock function'              => "SELECT GET_LOCK('a', 1)",
    'sequence'                   => 'SELECT NEXTVAL(s)',
    'executable comment'         => 'SELECT 1 /*! INTO OUTFILE "x" */',
    'mariadb executable comment' => 'SELECT 1 /*M! , SLEEP(1) */',
    'hash comment'               => "SELECT 1 # comment",
    'open string'                => "SELECT 'abc",
    'open comment'               => 'SELECT 1 /* abc',
    'backslash keeps string open' => "SELECT 'abc\\'",
];

foreach ($rejected as $name => $input) {
    try {
        QueryGuard::clean($input);
        $check(false, "$name should be rejected");
    } catch (UnsafeQueryException $e) {
        $check(true, $name);
    }
}

// Output escaping, using made-up values only.
$render = function (array $data): string {
    extract($data);
    ob_start();
    require dirname(__DIR__) . '/src/mod_querytable/tmpl/default.php';

    return ob_get_clean();
};
$attack = '"><script>alert(1)</script>\'&';
$base   = ['columns' => [$attack], 'rows' => [[$attack => $attack]], 'message' => null, 'pageLength' => 10, 'search' => true, 'labels' => ['search' => $attack]];
$html   = $render($base);
$check(!str_contains($html, '<script'), 'no raw markup from headings, values or labels');
$check(substr_count($html, '&lt;script&gt;') === 3, 'heading, value and label are all shown as text');

$html = $render(['rows' => [['a' => null, 'b' => 0]], 'columns' => ['a', 'b']] + $base);
$check(str_contains($html, '<td></td><td>0</td>'), 'NULL is empty and zero is shown');

$html = $render(['rows' => [['a' => "bad \xC3 byte"]], 'columns' => ['a']] + $base);
$check(str_contains($html, 'bad ') && str_contains($html, ' byte'), 'invalid UTF-8 does not blank the cell');

$html = $render(['message' => '<b>x</b>'] + $base);
$check(str_contains($html, '&lt;b&gt;') && !str_contains($html, '<table'), 'a message replaces the table and is escaped');

// Which database a server script may use.
require $root . '/scripts/lib/guard.php';
require $root . '/scripts/lib/bootstrap.php';

foreach (
    [
    ['mysite', 'mysite', true, 'matching name'],
    ['mysite', null, false, 'no name'],
    ['mysite', '', false, 'empty name'],
    ['mysite', 'mysite_test', false, 'another database'],
    ['mysite', 'MYSITE', false, 'different spelling'],
    ['mysite', '1', false, 'vague value'],
    ] as [$database, $named, $allowed, $name]
) {
    $check((querytableRefusal($database, $named) === null) === $allowed, "guard: $name");
}

$check(
    toPlaceholder("SELECT abc_a.x, 'my_abc_' FROM abc_a", 'abc_') === "SELECT #__a.x, 'my_abc_' FROM #__a",
    'the prefix is replaced in table names only'
);

echo "$passed passed, " . count($failed) . " failed\n";

foreach ($failed as $name) {
    echo "FAIL: $name\n";
}

exit($failed ? 1 : 0);
