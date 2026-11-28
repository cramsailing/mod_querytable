<?php

/**
 * Which database a script may use.
 *
 * Every run must name the database with --database=NAME, and it must match the
 * one in the site's configuration. This stops a command meant for a test copy
 * from changing the live site, and the other way round.
 */

declare(strict_types=1);

/** Why the run must be refused, or null if it may go ahead. */
function querytableRefusal(string $configured, ?string $named): ?string
{
    if ($named === null || $named === '') {
        return 'Name the database to use with --database=NAME.';
    }

    return $named === $configured
        ? null
        : '--database does not match the database in this site\'s configuration.';
}
