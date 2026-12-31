<?php

namespace Flyokai\Application\Console\Execution\ClusterStart;

use Amp\Cluster\ClusterWatcher;
use Amp\Injector\Container;
use Amp\Injector\InjectionException;
use Amp\Injector\LifecycleException;
use Amp\TimeoutCancellation;
use CuyZ\Valinor\Mapper\MappingError;
use Flyokai\Application\Application\Logger as ApplicationLogger;
use Flyokai\Application\Bootstrap\BootstrapException;
use Flyokai\Application\Console\Execution\ClusterStart\Base as BaseExecution;
use Flyokai\Application\Console\Execution\SymfonyContext;
use Flyokai\Application\Console\InputDefinition\ClusterStart\BaseTuner as BaseDefinition;
use Flyokai\Application\Di\DiException;
use Flyokai\Generic\Execution;
use MJS\TopSort\CircularDependencyException;
use MJS\TopSort\ElementNotFoundException;
use Revolt\EventLoop;

/**
 * @implements Execution<SymfonyContext>
 */
class Start implements Execution
{

    public function __construct(
        protected Container $container,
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
        $application = $context->getTweak(BaseExecution::TWEAK_APP);
        $clusterWatcher = $context->getTweak(BaseExecution::TWEAK_WATCHER);
        $logger = $application->getContainer()->get(ApplicationLogger::class);

        $shutdownTimeout = $context->input->getOption(BaseDefinition::SHUTDOWN_TIMEOUT);
        $workers = $context->input->getOption(BaseDefinition::WORKERS);

        $stopHandler = function (string $watcherId, int $signalNumber)
            use ($clusterWatcher, $logger, $shutdownTimeout, $context)
        : void {
            $this->stopHandler(
                $watcherId, $signalNumber, $context, $clusterWatcher, $logger, $shutdownTimeout
            );
        };

        foreach ($this->getStopSignalList() as $signo) {
            EventLoop::unreference(EventLoop::onSignal($signo, $stopHandler));
        }

        $restartHandler = function (string $watcherId, int $signalNumber)
            use ($clusterWatcher, $logger, $shutdownTimeout, $context)
        : void {
            $this->restartHandler(
                $watcherId, $signalNumber, $context, $clusterWatcher, $logger, $shutdownTimeout
            );
        };

        foreach ($this->getRestartSignalList() as $signo) {
            EventLoop::unreference(EventLoop::onSignal($signo, $restartHandler));
        }

        $clusterWatcher->start($workers);

    }

    protected function restartHandler(
        string $watcherId,
        int $signalNumber,
        SymfonyContext $context,
        ClusterWatcher $clusterWatcher,
        ApplicationLogger $logger,
        float $shutdownTimeout,
    ): void {
        EventLoop::disable($watcherId);
        $clusterWatcher->restart();
        //$clusterWatcher->stop($shutdownTimeout > 0 ? new TimeoutCancellation($shutdownTimeout) : null);
        EventLoop::enable($watcherId);
        //$this->container->get('command:cluster-start:execution')->execute($context);
    }

    protected function stopHandler(
        string $watcherId,
        int $signalNumber,
        SymfonyContext $context,
        ClusterWatcher $clusterWatcher,
        ApplicationLogger $logger,
        float $shutdownTimeout,
    ): void {
        EventLoop::cancel($watcherId);
        $logger->info(sprintf('Stopping cluster due to received signal: %d', $signalNumber));
        $clusterWatcher->stop($shutdownTimeout > 0 ? new TimeoutCancellation($shutdownTimeout) : null);
    }

    /**
     * @return int[]
     */
    protected function getRestartSignalList(): array
    {
        return [
            defined('SIGUSR1') ? \SIGUSR1 : 10
        ];
    }

    /**
     * @return int[]
     */
    protected function getStopSignalList(): array
    {
        return [
            \defined('SIGHUP') ? \SIGHUP : 1,
            \defined('SIGINT') ? \SIGINT : 2,
            \defined('SIGQUIT') ? \SIGQUIT : 3,
            \defined('SIGTERM') ? \SIGTERM : 15,
        ];
    }
}
