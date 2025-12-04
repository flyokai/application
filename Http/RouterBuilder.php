<?php

namespace Flyokai\Application\Http;

use Amp\Http\Server\RequestHandler;
use Flyokai\Application\Http\RouterBuilder\Options as Options;

interface RouterBuilder
{
    public const DEFAULT_CACHE_SIZE = 512;

    public function addRoute(
        string|array $method,
        string $uri,
        RequestHandler $requestHandler
    ): self;

    public function tune(mixed ...$args): void;
    public function build(): RequestHandler;
}
