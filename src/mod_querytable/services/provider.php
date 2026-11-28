<?php

/**
 * @license GPL-2.0-or-later
 */

use Joomla\CMS\Extension\Service\Provider\HelperFactory;
use Joomla\CMS\Extension\Service\Provider\Module;
use Joomla\CMS\Extension\Service\Provider\ModuleDispatcherFactory;
use Joomla\DI\Container;
use Joomla\DI\ServiceProviderInterface;

\defined('_JEXEC') or die;

return new class () implements ServiceProviderInterface {
    public function register(Container $container): void
    {
        $container->registerServiceProvider(new ModuleDispatcherFactory('\\Querytable\\Module\\Querytable'));
        $container->registerServiceProvider(new HelperFactory('\\Querytable\\Module\\Querytable\\Site\\Helper'));
        $container->registerServiceProvider(new Module());
    }
};
