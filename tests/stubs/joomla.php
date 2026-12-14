<?php

/**
 * Minimal stand-ins for the Joomla classes this module uses, so static analysis
 * can run without a Joomla install. They are never loaded at runtime and are not
 * part of the installable zip. Add only what the analysed code actually calls.
 */

namespace Joomla\CMS\Dispatcher {
    abstract class AbstractModuleDispatcher
    {
        /** @var object */
        protected $module;

        /** @return array<string, mixed> */
        protected function getLayoutData()
        {
            return [];
        }

        /** @return mixed */
        public function getApplication()
        {
            return null;
        }
    }
}

namespace Joomla\CMS\Helper {
    interface HelperFactoryAwareInterface
    {
    }

    trait HelperFactoryAwareTrait
    {
        /** @return object */
        public function getHelperFactory()
        {
            return new \stdClass();
        }
    }
}

namespace Joomla\CMS\Form {
    class Form
    {
    }

    class FormRule
    {
    }
}

namespace Joomla\CMS\User {
    interface CurrentUserInterface
    {
    }

    trait CurrentUserTrait
    {
        /** @return object */
        public function getCurrentUser()
        {
            return new \stdClass();
        }
    }
}

namespace Joomla\Database {
    interface DatabaseAwareInterface
    {
    }

    trait DatabaseAwareTrait
    {
        /** @return \Joomla\Database\DatabaseInterface */
        public function getDatabase()
        {
            throw new \RuntimeException();
        }
    }

    interface DatabaseInterface
    {
        /** @return $this */
        public function setQuery(string|QueryInterface $query);

        /** @return array<int, array<string, mixed>>|null */
        public function loadAssocList();

        /** @return mixed */
        public function loadResult();

        /** @return \Joomla\Database\QueryInterface */
        public function getQuery(bool $new = false);

        public function quoteName(string $name): string;

        public function quote(string $text): string;
    }

    interface QueryInterface
    {
        /** @return $this */
        public function select(string $columns);

        /** @return $this */
        public function from(string $table);

        /** @return $this */
        public function where(string $conditions);

        /** @return $this */
        public function bind(string $key, mixed &$value, string $dataType = '');
    }

    class ParameterType
    {
        public const INTEGER = 'int';
        public const STRING = 'string';
    }
}

namespace Joomla\CMS\Log {
    class Log
    {
        public const ALL = 30719;
        public const ERROR = 8;

        /**
         * @param array<string, string> $options
         * @param array<int, string>    $categories
         */
        public static function addLogger(array $options, int $priorities = self::ALL, array $categories = []): void
        {
        }

        public static function add(string $entry, int $priority, string $category = ''): void
        {
        }
    }
}

namespace Joomla\CMS\Language {
    class Text
    {
        public static function _(string $string): string
        {
            return $string;
        }

        public static function sprintf(string $string, mixed ...$args): string
        {
            return $string;
        }
    }
}

namespace Joomla\Registry {
    class Registry
    {
        /** @param array<string, mixed>|string|null $data */
        public function __construct($data = null)
        {
        }

        /** @param mixed $default @return mixed */
        public function get(string $path, $default = null)
        {
            return $default;
        }
    }
}

namespace Joomla\DI {
    class Container
    {
        /** @return $this */
        public function registerServiceProvider(ServiceProviderInterface $provider)
        {
            return $this;
        }
    }

    interface ServiceProviderInterface
    {
    }
}

namespace Joomla\CMS\Extension\Service\Provider {
    class HelperFactory implements \Joomla\DI\ServiceProviderInterface
    {
        public function __construct(string $namespace = '')
        {
        }
    }

    class Module implements \Joomla\DI\ServiceProviderInterface
    {
    }

    class ModuleDispatcherFactory implements \Joomla\DI\ServiceProviderInterface
    {
        public function __construct(string $namespace = '')
        {
        }
    }
}

namespace {
    class JConfig
    {
        public string $host = '';
        public string $user = '';
        public string $password = '';
        public string $db = '';
        public string $dbprefix = '';
    }
}
