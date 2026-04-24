<?php

namespace Flyokai\Application\Cluster\Channel;

use Amp\Injector\Composition\Composition;
use Amp\Injector\Composition\CompositionImpl;
use Flyokai\AmpChannelDispatcher\DefaultErrorHandler;
use Flyokai\AmpChannelDispatcher\ErrorHandler;
use Flyokai\AmpChannelDispatcher\Request;
use Flyokai\AmpChannelDispatcher\RequestHandler;
use Flyokai\AmpChannelDispatcher\Response;

class RootRequestHandler implements RequestHandler
{
    /**
     * @param CompositionImpl<class-string, RequestHandler> $handlers
     */
    public function __construct(
        private Composition $handlers,
        private ErrorHandler $errorHandler = new DefaultErrorHandler,
    )
    {
    }

    public function handleRequest(Request $request): Response
    {
        $requestClass = get_class($request);
        if (!$this->handlers->offsetExists($requestClass)) {
            return $this->errorHandler->handleError(
                message: sprintf('Cannot find handler for %s', $requestClass),
                request: $request
            );
        }
        return $this->handlers->offsetGet($requestClass)->handleRequest($request);
    }
}
