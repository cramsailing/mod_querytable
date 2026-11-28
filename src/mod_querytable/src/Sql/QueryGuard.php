<?php

/**
 * Read-only checks for the SQL a module is allowed to run.
 *
 * This class has no Joomla dependency, so it can be tested on its own.
 *
 * It catches mistakes. It is not a security boundary: anyone allowed to edit a
 * query can read any table that the site's database user can read.
 *
 * @license GPL-2.0-or-later
 */

namespace Querytable\Module\Querytable\Site\Sql;

\defined('_JEXEC') or die;

final class QueryGuard
{
    /** Clauses that write, lock, or are otherwise not a plain read. */
    private const FORBIDDEN_CLAUSES = [
        'INTO'               => '/\bINTO\b/i',
        'FOR UPDATE'         => '/\bFOR\s+UPDATE\b/i',
        'LOCK IN SHARE MODE' => '/\bLOCK\s+IN\s+SHARE\s+MODE\b/i',
        'variable assignment' => '/:=/',
        'NEXT VALUE FOR'     => '/\bNEXT\s+VALUE\s+FOR\b/i',
    ];

    /** Functions that read files, stall the server, take locks or change state. */
    private const FORBIDDEN_FUNCTIONS = '/\b(LOAD_FILE|SLEEP|BENCHMARK|GET_LOCK|RELEASE_LOCK|RELEASE_ALL_LOCKS|MASTER_POS_WAIT|NEXTVAL|SETVAL)\s*\(/i';

    /**
     * Check a query and return the form that is safe to run: comments removed
     * and the trailing semicolon dropped. Text inside quotes is never changed.
     *
     * @throws UnsafeQueryException
     */
    public static function clean(string $query): string
    {
        [$sql, $code, $names] = self::scan($query);

        $sql   = trim($sql);
        $code  = trim($code);
        $names = trim($names);

        // One trailing semicolon is allowed.
        if (str_ends_with($code, ';')) {
            $sql   = rtrim(substr($sql, 0, -1));
            $code  = rtrim(substr($code, 0, -1));
            $names = rtrim(substr($names, 0, -1));
        }

        if ($code === '') {
            throw new UnsafeQueryException('The query is empty.');
        }

        if (str_contains($code, ';')) {
            throw new UnsafeQueryException('Only one statement is allowed.');
        }

        if (!preg_match('/^SELECT\b/i', $code)) {
            throw new UnsafeQueryException('The query must start with SELECT.');
        }

        foreach (self::FORBIDDEN_CLAUSES as $label => $pattern) {
            if (preg_match($pattern, $code)) {
                throw new UnsafeQueryException('Not allowed in a query: ' . $label . '.');
            }
        }

        // Checked against $names so that a backtick-quoted function name is also caught.
        if (preg_match(self::FORBIDDEN_FUNCTIONS, $names, $match)) {
            throw new UnsafeQueryException('Function not allowed in a query: ' . strtoupper($match[1]) . '.');
        }

        return $sql;
    }

    /**
     * Walk the query once, tracking quotes and comments.
     *
     * Returns three strings of the query without its comments:
     *   0: the SQL to run
     *   1: code only, with the contents of every quoted section removed
     *   2: as 1, but keeping backtick-quoted names (without the backticks)
     *
     * @return array{0: string, 1: string, 2: string}
     *
     * @throws UnsafeQueryException
     */
    private static function scan(string $query): array
    {
        $sql    = '';
        $code   = '';
        $names  = '';
        $length = \strlen($query);

        for ($i = 0; $i < $length; $i++) {
            $char = $query[$i];
            $next = $query[$i + 1] ?? '';

            if ($char === "'" || $char === '"' || $char === '`') {
                $end = self::closingQuote($query, $i, $char);
                $sql .= substr($query, $i, $end - $i + 1);
                $code .= $char . $char;
                $names .= $char === '`' ? substr($query, $i + 1, $end - $i - 1) : $char . $char;
                $i = $end;
                continue;
            }

            // "-- " comments need whitespace (or the end of the text) after the dashes.
            if ($char === '-' && $next === '-' && ($i + 2 >= $length || ord($query[$i + 2]) <= 32)) {
                $newline = strpos($query, "\n", $i);
                $i       = $newline === false ? $length : $newline - 1;
                $sql .= ' ';
                $code .= ' ';
                $names .= ' ';
                continue;
            }

            if ($char === '/' && $next === '*') {
                $kind = substr($query, $i + 2, 2);

                if (str_starts_with($kind, '!') || strcasecmp($kind, 'M!') === 0) {
                    throw new UnsafeQueryException('Executable comments are not allowed.');
                }

                $close = strpos($query, '*/', $i + 2);

                if ($close === false) {
                    throw new UnsafeQueryException('A comment is not closed.');
                }

                $i = $close + 1;
                $sql .= ' ';
                $code .= ' ';
                $names .= ' ';
                continue;
            }

            // "#__" is Joomla's table prefix. Any other "#" would start a comment.
            if ($char === '#') {
                if (substr($query, $i, 3) !== '#__') {
                    throw new UnsafeQueryException('"#" comments are not allowed. Use "-- " instead.');
                }

                $sql .= '#__';
                $code .= '#__';
                $names .= '#__';
                $i += 2;
                continue;
            }

            $sql .= $char;
            $code .= $char;
            $names .= $char;
        }

        return [$sql, $code, $names];
    }

    /**
     * Position of the quote that closes the one at $start. Handles doubled
     * quotes, and backslash escapes in string literals.
     *
     * @throws UnsafeQueryException
     */
    private static function closingQuote(string $query, int $start, string $quote): int
    {
        $length = \strlen($query);

        for ($i = $start + 1; $i < $length; $i++) {
            if ($query[$i] === '\\' && $quote !== '`') {
                $i++;
                continue;
            }

            if ($query[$i] === $quote) {
                if (($query[$i + 1] ?? '') === $quote) {
                    $i++;
                    continue;
                }

                return $i;
            }
        }

        throw new UnsafeQueryException('A quoted section is not closed.');
    }
}
