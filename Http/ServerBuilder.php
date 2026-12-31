<?php

namespace Flyokai\Application\Http;

use Amp\Http\Server\ErrorHandler;
use Amp\Http\Server\RequestHandler;
use Amp\Socket\BindContext;
use Amp\Socket\SocketAddress;
use Amp\Http\Server\HttpServer;

interface ServerBuilder
{
    public function getState(): ServerBuilder\State;
    public function getErrorHandler(): ErrorHandler;
    public function setErrorHandler(ErrorHandler $errorHandler): self;
    public function addAddress(SocketAddress|string $socketAddress, ?BindContext $bindContext = null): self;
    public function tune(mixed ...$args): void;
    public function build(): HttpServer;
}
