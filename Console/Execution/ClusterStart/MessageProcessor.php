<?php

namespace Flyokai\Application\Console\Execution\ClusterStart;

use Amp\Injector\InjectionException;
use Amp\Injector\LifecycleException;
use Amp\Injector\Meta\ParameterAttribute\ServiceParameter;
use CuyZ\Valinor\Mapper\MappingError;
use Flyokai\Application\Bootstrap\BootstrapException;
use Flyokai\Application\Cluster\Watcher\MessageProcessor as WatcherMessageProcessor;
use Flyokai\Application\Console\Execution\ClusterStart\Base as BaseExecution;
use Flyokai\Application\Console\Execution\SymfonyContext;
use Flyokai\Application\Di\DiException;
use Flyokai\Generic\Execution;
use MJS\TopSort\CircularDependencyException;
use MJS\TopSort\ElementNotFoundException;

/**
 * @implements Execution<SymfonyContext>
 */
class MessageProcessor implements Execution
{
    public function __construct(
        #[ServiceParameter] private readonly WatcherMessageProcessor $messageProcessor,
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
        /** @var \Amp\Cluster\ClusterWatcher $clusterWatcher */
        $clusterWatcher = $context->getTweak(BaseExecution::TWEAK_WATCHER);

        $this->messageProcessor->run($clusterWatcher);

    }
}
