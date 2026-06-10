<?php

namespace Flyokai\Application\Console\Execution\ClusterStart;

use Amp\Cluster\ClusterWatcher;
use Amp\Injector\InjectionException;
use Amp\Injector\LifecycleException;
use Amp\Parallel\Ipc\LocalIpcHub;
use CuyZ\Valinor\Mapper\MappingError;
use Flyokai\Application\Application\Logger as ApplicationLogger;
use Flyokai\Application\Bootstrap\BootstrapException;
use Flyokai\Application\Cluster\ContextFactory as MyContextFactory;
use Flyokai\Application\Console\Execution\ClusterStart\Base as BaseExecution;
use Flyokai\Application\Console\Execution\SymfonyContext;
use Flyokai\Application\Console\InputDefinition\ClusterStart\BaseTuner as MyInputDefinition;
use Flyokai\Application\DB\Config;
use Flyokai\Application\Di\DiException;
use Flyokai\Generic\Execution;
use MJS\TopSort\CircularDependencyException;
use MJS\TopSort\ElementNotFoundException;

/**
 * @implements Execution<SymfonyContext>
 */
class InitWatcher implements Execution
{
    public function __construct(protected Config $config)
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
        $application = $context->getTweak(BaseExecution::TWEAK_APP);
        $workerArguments = $context->getTweak(BaseExecution::TWEAK_WORKER_ARGS);

        $workers = $input->getOption(MyInputDefinition::WORKERS);

        /** @var ApplicationLogger $logger */
        $logger = $application->getContainer()->get(ApplicationLogger::class);

        $logger->info("Starting cluster PID " . getmypid() . " with " . $workers . " workers");

        if (isset($pidFilePath)) {
            $logger->info("Wrote PID file to " . $pidFilePath);
        }

        $clusterIpcHub = new LocalIpcHub();
        $clusterContextFactory = new MyContextFactory(
            ipcHub: $clusterIpcHub,
            useProcess: true
        );

        array_unshift($workerArguments, FLYOK_CLUSTER_WORKER);

        $watcher = new ClusterWatcher(
            $workerArguments,
            $logger,
            $clusterIpcHub,
            $clusterContextFactory
        );

        $context->addTweak(BaseExecution::TWEAK_WATCHER, $watcher);
        $context->addTweak(BaseExecution::TWEAK_IPC_HUB, $clusterIpcHub);
    }
}
