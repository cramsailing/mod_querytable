<?php

/**
 * @license GPL-2.0-or-later
 */

namespace Querytable\Module\Querytable\Site\Dispatcher;

use Joomla\CMS\Dispatcher\AbstractModuleDispatcher;
use Joomla\CMS\Helper\HelperFactoryAwareInterface;
use Joomla\CMS\Helper\HelperFactoryAwareTrait;
use Joomla\CMS\Language\Text;

\defined('_JEXEC') or die;

class Dispatcher extends AbstractModuleDispatcher implements HelperFactoryAwareInterface
{
    use HelperFactoryAwareTrait;

    private const PAGE_LENGTHS = [10, 25, 50, 100];

    protected function getLayoutData()
    {
        $data   = parent::getLayoutData();
        $params = $data['params'];
        $table  = $this->getHelperFactory()
            ->getHelper('TableHelper')
            ->getTable((string) $params->get('query', ''), (int) $this->module->id);

        $message = null;

        if ($table['failed']) {
            $message = Text::_('MOD_QUERYTABLE_UNAVAILABLE');
        } elseif (!$table['rows']) {
            $message = Text::_('MOD_QUERYTABLE_NO_DATA');
        } else {
            $assets = $this->getApplication()->getDocument()->getWebAssetManager();
            $assets->getRegistry()->addExtensionRegistryFile('mod_querytable');
            $assets->useStyle('mod_querytable.table')->useScript('mod_querytable.table');
        }

        $pageLength = (int) $params->get('page_length', 10);

        return array_merge($data, $table, [
            'message'    => $message,
            'pageLength' => \in_array($pageLength, self::PAGE_LENGTHS, true) ? $pageLength : 10,
            'search'     => (bool) $params->get('search', 1),
            'labels'     => [
                'search'   => Text::_('MOD_QUERYTABLE_SEARCH'),
                'length'   => Text::_('MOD_QUERYTABLE_ROWS_PER_PAGE'),
                'info'     => Text::_('MOD_QUERYTABLE_INFO'),
                'filtered' => Text::_('MOD_QUERYTABLE_INFO_FILTERED'),
                'none'     => Text::_('MOD_QUERYTABLE_NO_MATCH'),
                'previous' => Text::_('MOD_QUERYTABLE_PREVIOUS'),
                'next'     => Text::_('MOD_QUERYTABLE_NEXT'),
            ],
        ]);
    }
}
