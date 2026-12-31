<?php

namespace Flyokai\Application\Http;

use Amp\Http\Server\HttpServer;
use Amp\Http\Server\HttpServerStatus;
use Amp\Http\Server\RequestHandler;
use Flyokai\Application\Http\ServerRunner\Config;
use Flyokai\Application\Http\ServerRunner\RuntimeException;
use Flyokai\Application\Http\ServerRunner\InvalidStateException;

/**
 * Don't use container->get(...) for this service until application started
 * otherwise it will try to start http server earlier then expected
 */
class ServerRunnerImpl implements ServerRunner
{
    private HttpServer $server;
    private RequestHandler $router;

    private ServerRunnerStatus $status = ServerRunnerStatus::None;

    public function __construct(
        private Config $config = new Config
    ) {
    }

    public function start(): void {
        if (!in_array($this->status, [ServerRunnerStatus::None, ServerRunnerStatus::Stopped])) {
            throw new RuntimeException('Server already started or not yet stopped');
        }

        $this->assertConfig();

        $this->status = ServerRunnerStatus::Starting;

        $serverBuilder = $this->config->getState()->getServerBuilder();
        $routerBuilder = $this->config->getState()->getRouterBuilder();

        $this->server = $serverBuilder->build();
        $routerBuilder->tune(httpServer: $this->server);
        $this->router = $routerBuilder->build();

        foreach ($this->onStart as $onStart) {
            $this->server->onStart($onStart);
        }

        foreach ($this->onStop as $onStop) {
            $this->server->onStop($onStop);
        }

        $this->server->start($this->router, $serverBuilder->getErrorHandler());

        $this->status = ServerRunnerStatus::Started;
    }

    public function restart(): void
    {
        $this->stop();
        $this->start();
    }

    public function stop(): void
    {
        if ($this->status != ServerRunnerStatus::Started) {
            throw new RuntimeException('Server is not started or stopped');
        }
        $this->status = ServerRunnerStatus::Stopping;
        $this->server->stop();
        $this->status = ServerRunnerStatus::Stopped;
    }

    /**
     * @var \Closure[]
     */
    private $onStart = [];
    public function onStart(\Closure $onStart, string $key): void
    {
        $this->onStart[$key] = $onStart;
    }

    /**
     * @var \Closure[]
     */
    private $onStop = [];
    public function onStop(\Closure $onStop, string $key): void
    {
        $this->onStop[$key] = $onStop;
    }

    public function getStatus(): ServerRunnerStatus
    {
        return $this->status;
    }

    public function getServerStatus(): HttpServerStatus
    {
        if ($this->status == ServerRunnerStatus::None) {
            throw new RuntimeException('Server is not started');
        }
        return $this->server->getStatus();
    }

    private function assertConfig(): void
    {
        $requiredParams = [
            'routerBuilder', 'serverBuilder'
        ];
        $configState = $this->config->getState();
        foreach ($requiredParams as $param) {
            if (!$configState->{$param}) {
                throw InvalidStateException::fromParameter($param);
            }
        }
    }

    public function tuneConfig(mixed ...$args): self
    {
        if ($this->status != ServerRunnerStatus::None) {
            throw new RuntimeException('Cannot tune config: runner already started');
        }
        $this->config->tune(...$args);
        return $this;
    }

}
