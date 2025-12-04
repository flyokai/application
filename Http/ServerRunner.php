<?php

namespace Flyokai\Application\Http;

use Amp\Http\Server\HttpServer;
use Amp\Http\Server\HttpServerStatus;
use Flyokai\Application\Http\ServerRunner\Config;

interface ServerRunner
{
    /**
     * @return void
     * @throws \Exception
     */
    public function start(): void;

    public function restart(): void;

    public function stop(): void;

    /**
     * @param \Closure(HttpServer):void $onStart
     * @param string $key
     */
    public function onStart(\Closure $onStart, string $key): void;

    /**
     * @param \Closure(HttpServer):void $onStop
     * @param string $key
     */
    public function onStop(\Closure $onStop, string $key): void;

    public function getStatus(): ServerRunnerStatus;

    public function getServerStatus(): HttpServerStatus;

    public function tuneConfig(mixed ...$args): self;
}
