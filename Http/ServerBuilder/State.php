<?php

namespace Flyokai\Application\Http\ServerBuilder;

use Amp\Http\Server\Driver\ClientFactory;
use Amp\Http\Server\Driver\HttpDriverFactory;
use Amp\Http\Server\Middleware\AllowedMethodsMiddleware;
use Amp\Socket\ServerSocketFactory;
use Psr\Log\LoggerInterface as PsrLogger;

class State
{
    use \Flyokai\DataMate\Helper\DtoTrait;

    /**
     * @param PsrLogger|null $logger
     * @param ServerSocketFactory|null $serverSocketFactory
     * @param ClientFactory|null $clientFactory
     * @param mixed[] $middleware
     * @param string[] $allowedMethods
     * @param HttpDriverFactory|null $httpDriverFactory
     */
    public function __construct(
        public readonly ?PsrLogger           $logger = null,
        public readonly ?ServerSocketFactory $serverSocketFactory = null,
        public readonly ?ClientFactory       $clientFactory = null,
        public readonly array                $middleware = [],
        public readonly array                $allowedMethods = AllowedMethodsMiddleware::DEFAULT_ALLOWED_METHODS,
        public readonly ?HttpDriverFactory   $httpDriverFactory = null,
    ) {
    }

    public function getLogger(): PsrLogger
    {
        return $this->logger ?? throw new \RuntimeException(
            sprintf("%s::%s is undefined", self::class, 'logger')
        );
    }

    public function getServerSocketFactory(): ServerSocketFactory
    {
        return $this->serverSocketFactory ?? throw new \RuntimeException(
            sprintf("%s::%s is undefined", self::class, 'serverSocketFactory')
        );
    }

    public function getClientFactory(): ClientFactory
    {
        return $this->clientFactory ?? throw new \RuntimeException(
            sprintf("%s::%s is undefined", self::class, 'clientFactory')
        );
    }

    /**
     * @return mixed[]
     */
    public function getMiddleware(): array
    {
        return $this->middleware;
    }

    /**
     * @return string[]
     */
    public function getAllowedMethods(): array
    {
        return $this->allowedMethods;
    }

    public function getHttpDriverFactory(): HttpDriverFactory
    {
        return $this->httpDriverFactory ?? throw new \RuntimeException(
            sprintf("%s::%s is undefined", self::class, 'httpDriverFactory')
        );
    }
}
