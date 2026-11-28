<?php

/**
 * Validates the query field when a module is saved in the administrator.
 *
 * @license GPL-2.0-or-later
 */

namespace Querytable\Module\Querytable\Site\Rule;

use Querytable\Module\Querytable\Site\Sql\QueryGuard;
use Querytable\Module\Querytable\Site\Sql\UnsafeQueryException;
use Joomla\CMS\Form\Form;
use Joomla\CMS\Form\FormRule;
use Joomla\CMS\Language\Text;
use Joomla\CMS\User\CurrentUserInterface;
use Joomla\CMS\User\CurrentUserTrait;
use Joomla\Database\DatabaseAwareInterface;
use Joomla\Database\DatabaseAwareTrait;
use Joomla\Database\ParameterType;
use Joomla\Registry\Registry;

\defined('_JEXEC') or die;

class ReadonlyqueryRule extends FormRule implements CurrentUserInterface, DatabaseAwareInterface
{
    use CurrentUserTrait;
    use DatabaseAwareTrait;

    public function test(\SimpleXMLElement $element, $value, $group = null, ?Registry $input = null, ?Form $form = null)
    {
        $value = (string) $value;

        try {
            QueryGuard::clean($value);
        } catch (UnsafeQueryException $error) {
            return new \UnexpectedValueException(Text::sprintf('MOD_QUERYTABLE_ERROR_QUERY', $error->getMessage()));
        }

        // Only Super Users may add or change a query. Others may save it unchanged.
        if ($this->getCurrentUser()->authorise('core.admin')) {
            return true;
        }

        $stored = $this->storedQuery((int) ($input ? $input->get('id', 0) : 0));

        if ($stored !== null && self::normalise($stored) === self::normalise($value)) {
            return true;
        }

        return new \UnexpectedValueException(Text::_('MOD_QUERYTABLE_ERROR_SUPER_USER'));
    }

    private function storedQuery(int $id): ?string
    {
        if ($id < 1) {
            return null;
        }

        $db    = $this->getDatabase();
        $query = $db->getQuery(true)
            ->select($db->quoteName('params'))
            ->from($db->quoteName('#__modules'))
            ->where($db->quoteName('id') . ' = :id')
            ->where($db->quoteName('module') . ' = ' . $db->quote('mod_querytable'))
            ->bind(':id', $id, ParameterType::INTEGER);
        $params = $db->setQuery($query)->loadResult();

        return $params === null ? null : (string) (new Registry($params))->get('query', '');
    }

    /** Browsers change line endings when a form is submitted. */
    private static function normalise(string $query): string
    {
        return trim(str_replace("\r\n", "\n", $query));
    }
}
