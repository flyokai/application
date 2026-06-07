<?php

namespace Flyokai\Application\Cluster\Worker\Channel;

use Amp\Injector\Meta\ParameterAttribute\FactoryParameter;
use Amp\Injector\Meta\ParameterAttribute\ServiceParameter;
use Psr\Log\LoggerInterface;
use Flyokai\AmpChannelDispatcher\DefaultErrorHandler;
use Flyokai\AmpChannelDispatcher\Dispatcher;
use Flyokai\AmpChannelDispatcher\Dispatcher\ContextFactory;
use Flyokai\AmpChannelDispatcher\Dispatcher\ContextFactoryImpl;
use Flyokai\AmpChannelDispatcher\ErrorHandler;
use Flyokai\AmpChannelDispatcher\Message;
use Flyokai\AmpChannelDispatcher\RequestHandler;

class MessageHandler implements \Flyokai\Application\Cluster\Worker\MessageHandler
{
    use \Flyokai\Application\Cluster\Channel\MessageHandlerTrait;

    public function __construct(
        #[FactoryParameter(Dispatcher::class)] private \Closure $dispatcherFactory,
        #[FactoryParameter(DispatcherChannel::class)] private \Closure $dispatcherChannelFactory,
        #[ServiceParameter] private LoggerInterface $logger,
        private RequestHandler $requestHandler,
        private ErrorHandler $errorHandler = new DefaultErrorHandler,
        private ContextFactory $contextFactory = new ContextFactoryImpl,
    )
    {
    }

    public function canHandle(mixed $message): bool
    {
        return $message instanceof Message;
    }

    public function handle(mixed $message): void
    {
        $this->start();
        $this->messageQueue->pushAsync($message);
    }

}
