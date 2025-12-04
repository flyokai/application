<?php

namespace Flyokai\Application\Console\Execution\WorkerStart;

use Amp\Injector\InjectionException;
use Amp\Injector\LifecycleException;
use Amp\Injector\Meta\ParameterAttribute\ServiceParameter;
use CuyZ\Valinor\Mapper\MappingError;
use Flyokai\Application\Bootstrap\BootstrapException;
use Flyokai\Application\Cluster\Worker\MessageProcessor as WorkerMessageProcessor;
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
        #[ServiceParameter] private readonly WorkerMessageProcessor $messageProcessor,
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
        $this->messageProcessor->run();
    }
}
