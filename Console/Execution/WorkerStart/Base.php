<?php

namespace Flyokai\Application\Console\Execution\WorkerStart;

use Amp\Injector\Container;
use Amp\Injector\InjectionException;
use Amp\Injector\LifecycleException;
use CuyZ\Valinor\Mapper\MappingError;
use Flyokai\Application\Application\Logger\StreamHandler as LoggerStreamHandler;
use Flyokai\Application\Bootstrap\BootstrapException;
use Flyokai\Application\Console\Execution\SymfonyContext;
use Flyokai\Application\Console\InputDefinition\WorkerStart\BaseTuner as BaseDefinition;
use Flyokai\Application\DB\Config as DbConfig;
use Flyokai\ApplicationCore\DB\ConnectionPool as DbConnectionPool;
use Flyokai\Application\DB\DefaultConfig as DefaultDbConfig;
use Flyokai\Application\DB\TwoLevelConnectionPool as DbTwoLevelConnectionPool;
use Flyokai\Application\Di\DiException;
use Flyokai\Generic\Execution;
use MJS\TopSort\CircularDependencyException;
use MJS\TopSort\ElementNotFoundException;

/**
 * @implements Execution<SymfonyContext>
 */
class Base implements Execution
{
    public function __construct(
        protected Container $container
    )
    {
    }

    /**
     * @param SymfonyContext $context
     *
     * @throws BootstrapException
     * @throws CircularDependencyException
     * @throws DiException
     * @throws ElementNotFoundException
     * @throws InjectionException
     * @throws LifecycleException
     * @throws MappingError
     * @throws \ReflectionException
     * @throws \Throwable
     */
    public function execute(mixed $context): void
    {
        $this->_execute($context);
    }

    /**
     * @throws CircularDependencyException
     * @throws DiException
     * @throws ElementNotFoundException
     * @throws InjectionException
     * @throws MappingError
     * @throws LifecycleException
     * @throws \ReflectionException
     * @throws \Throwable
     * @throws BootstrapException
     */
    protected function _execute(SymfonyContext $context): void
    {
        $input = $context->input;
        $logLevel = $input->getOption(BaseDefinition::LOG_LEVEL);
        $dbFirstLimit = $input->getOption(BaseDefinition::DB_FIRST_LIMIT);

        $container = $this->container;

        /** @var LoggerStreamHandler $loggerHandler */
        $loggerHandler = $container->get(LoggerStreamHandler::class);
        $loggerHandler->setLevel($logLevel);

        /** @var DefaultDbConfig $dbConfig */
        $dbConfig = $container->get(DbConfig::class);

        $maxConnections = $dbConfig->poolOptions()['max_connections'] ?? DefaultDbConfig::DEFAULT_POOL_SIZE;
        $firstMaxConnections = min($maxConnections, 900);
        $dbFirstLimit = $dbFirstLimit > 0 ? $dbFirstLimit : $firstMaxConnections;

        /** @var DbConnectionPool $dbConnectionPool */
        $dbConnectionPool = $container->get(DbConnectionPool::class);
        if ($dbConnectionPool instanceof DbTwoLevelConnectionPool) {
            $dbConnectionPool->setFirstLimit($dbFirstLimit);
        }

    }

}
