<?php

namespace Flyokai\Application\Console\Execution\ClusterStart;

use Amp\Injector\InjectionException;
use Amp\Injector\LifecycleException;
use CuyZ\Valinor\Mapper\MappingError;
use Flyokai\ApplicationCore\Application\ApplicationType;
use Flyokai\Application\Application\Logger\StreamHandler as LoggerStreamHandler;
use Flyokai\Application\Bootstrap\BootstrapException;
use Flyokai\Application\Bootstrap\Registry as BootstrapRegistry;
use Flyokai\Application\Bootstrap\RootBootstrap;
use Flyokai\Application\Console\Execution\SymfonyContext;
use Flyokai\Application\Console\InputDefinition\ClusterStart\BaseTuner as MyInputDefinition;
use Flyokai\Application\DB\Config as DbConfig;
use Flyokai\Application\DB\DefaultConfig as DbDefaultConfig;
use Flyokai\Application\Di\DiException;
use Flyokai\Application\Misc\CliArgumentParser;
use Flyokai\Generic\Execution;
use MJS\TopSort\CircularDependencyException;
use MJS\TopSort\ElementNotFoundException;
use Monolog\Formatter\LineFormatter;

/**
 * @implements Execution<SymfonyContext>
 */
class Base implements Execution
{
    public const TWEAK_APP = 'app';
    public const TWEAK_WORKER_ARGS = 'worker_arguments';
    public const TWEAK_WATCHER = 'watcher';
    public const TWEAK_IPC_HUB = 'ipc_hub';

    public function __construct(protected DbConfig $dbConfig)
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
        $maxConnections = $this->dbConfig->poolOptions()['max_connections'] ?? DbDefaultConfig::DEFAULT_POOL_SIZE;

        [,$workerArguments] = CliArgumentParser::parseArguments(
            [], $_SERVER['argc']??0, $_SERVER['argv']??[], true
        );

        $workers = $input->getOption(MyInputDefinition::WORKERS);
        $firstMaxConnections = min($maxConnections, floor(900/$workers));

        $rootBootstrap = new RootBootstrap(
            ApplicationType::Cluster,
            'cluster',
            BootstrapRegistry::modules(),
        );

        $application = $rootBootstrap->bootstrapApplication();

        $logLevel = $input->getOption(MyInputDefinition::LOG_LEVEL);
        $logFile = $input->getOption(MyInputDefinition::FILE);
        /** @var LoggerStreamHandler $loggerHandler */
        $loggerHandler = $application->getContainer()->get(LoggerStreamHandler::class);
        if ($logFile != 'STDOUT' && $logFile) {
            $loggerHandler
                ->setFile($logFile)
                ->setFormatter(new LineFormatter);
        }
        $loggerHandler->setLevel($logLevel);

        $application->start();

        if ($pidFile = $input->getOption(MyInputDefinition::PID_FILE)) {
            if (!file_put_contents($pidFile, getmypid())) {
                throw new \InvalidArgumentException("PID file $pidFile is not writable.");
            }
            $pidFilePath = realpath($pidFile);
            register_shutdown_function(static fn () => $pidFilePath && @unlink($pidFilePath));
        }

        array_push($workerArguments, '-l', $logLevel);
        array_push($workerArguments, '-m', $firstMaxConnections);
        array_push($workerArguments, '-a', $input->getOption(MyInputDefinition::ADDRESS));
        array_push($workerArguments, '-u', $input->getOption(MyInputDefinition::SOCKET));

        $context->addTweak(self::TWEAK_APP, $application);
        $context->addTweak(self::TWEAK_WORKER_ARGS, $workerArguments);

    }

}
