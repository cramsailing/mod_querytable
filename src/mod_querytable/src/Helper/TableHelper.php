<?php

/**
 * @license GPL-2.0-or-later
 */

namespace Querytable\Module\Querytable\Site\Helper;

use Querytable\Module\Querytable\Site\Sql\QueryGuard;
use Joomla\CMS\Log\Log;
use Joomla\Database\DatabaseAwareInterface;
use Joomla\Database\DatabaseAwareTrait;

\defined('_JEXEC') or die;

class TableHelper implements DatabaseAwareInterface
{
    use DatabaseAwareTrait;

    private const LOG_CATEGORY = 'mod_querytable';

    /**
     * Run a module's query.
     *
     * Column headings come from the SQL aliases, so they must be unique.
     *
     * @return array{columns: string[], rows: array<int, array>, failed: bool}
     */
    public function getTable(string $query, int $moduleId): array
    {
        try {
            $rows = $this->getDatabase()->setQuery(QueryGuard::clean($query))->loadAssocList() ?: [];
        } catch (\Throwable $error) {
            // The detail goes to the log only. Visitors never see database errors.
            Log::addLogger(['text_file' => self::LOG_CATEGORY . '.log.php'], Log::ALL, [self::LOG_CATEGORY]);
            Log::add(sprintf('Module %d: %s', $moduleId, $error->getMessage()), Log::ERROR, self::LOG_CATEGORY);

            return ['columns' => [], 'rows' => [], 'failed' => true];
        }

        return [
            'columns' => $rows ? array_map('strval', array_keys($rows[0])) : [],
            'rows'    => $rows,
            'failed'  => false,
        ];
    }
}
