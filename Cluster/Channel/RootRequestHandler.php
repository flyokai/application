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
        try {
            return $this->handlers->offsetGet($requestClass)->handleRequest($request);
        } finally {
            // Mirror HandlerGuardImpl: force refcount-cycle collection so the LinkPool's
            // PooledLink (held inside the repository's Adapter → Driver → Connection chain)
            // gets destructed promptly. Without this, channel-side repository calls (the
            // master serves cached `*Cached->get()` lookups from workers) accumulate
            // links until the pool saturates and wedges. Identified by [link-pool]
            // LEAK_TRACE pointing at RepositoryGetHandler / *RepositoryCached.
            \gc_collect_cycles();
        }
    }
}
