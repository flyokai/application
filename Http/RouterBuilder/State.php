<?php

namespace Flyokai\Application\Http\RouterBuilder;

use Amp\Http\Server\DefaultErrorHandler;
use Amp\Http\Server\ErrorHandler;
use Amp\Http\Server\HttpServer;
use Flyokai\Application\Http\RouterBuilder;
use Psr\Log\LoggerInterface;

class State
{
    use \Flyokai\DataMate\Helper\DtoTrait;

    /**
     * @param HttpServer|null $httpServer
     * @param LoggerInterface|null $logger
     * @param ErrorHandler $errorHandler
     * @param int $cacheSize
     */
    public function __construct(
        public readonly ?HttpServer $httpServer = null,
        public readonly ?LoggerInterface $logger = null,
        public readonly ErrorHandler $errorHandler = new DefaultErrorHandler,
        public readonly int $cacheSize = RouterBuilder::DEFAULT_CACHE_SIZE
    )
    {
    }
}
