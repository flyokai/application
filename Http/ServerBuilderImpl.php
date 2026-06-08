<?php

namespace Flyokai\Application\Http;

use Amp\Http\Server\DefaultErrorHandler;
use Amp\Http\Server\ErrorHandler;
use Amp\Http\Server\SocketHttpServer;
use Amp\Socket;
use Flyokai\Application\Http\ServerBuilder\State;
use Flyokai\Application\Http\ServerBuilder\InvalidStateException;
use Amp\Http\Server\HttpServer;

class ServerBuilderImpl implements ServerBuilder
{
    /**
     * @var array<array{'address': Socket\SocketAddress|string, 'context': Socket\BindContext|null}>
     */
    private array $addressList = [];

    private array $toUnlink = [];

    public function __construct(
        private State $state = new State,
        private ErrorHandler $errorHandler = new DefaultErrorHandler
    ) {
    }

    /**
     * @return HttpServer
     */
    public function build(): HttpServer
    {
        $this->assertState();
        $this->unlink();
        $ctorParams = $this->state->children();
        $server = new SocketHttpServer(...$ctorParams);
        foreach ($this->addressList as $address) {
            $__address = $address['address'];
            if ($__address instanceof Socket\UnixAddress
                && !$__address->isAbstract() && !$__address->isUnnamed()
            ) {
                $this->toUnlink[] = $address['address']->toString();
            }
            $server->expose($address['address'], $address['context']);
        }
        return $server;
    }

    public function __destruct()
    {
        $this->unlink();
    }

    private function unlink(): void
    {
        // Ignore errors when unlinking temp socket.
        \set_error_handler(static fn () => true);
        try {
            foreach ($this->toUnlink as $toUnlink) {
                \unlink($toUnlink);
            }
        } finally {
            \restore_error_handler();
            $this->toUnlink = [];
        }
    }

    public function getErrorHandler(): ErrorHandler
    {
        return $this->errorHandler;
    }

    public function setErrorHandler(ErrorHandler $errorHandler): self
    {
        $this->errorHandler = $errorHandler;
        return $this;
    }

    public function addAddress(Socket\SocketAddress|string $socketAddress, ?Socket\BindContext $bindContext = null): self
    {
        $this->addressList[] = [
            'address' => $socketAddress,
            'context' => $bindContext
        ];
        return $this;
    }

    public function getState(): ServerBuilder\State
    {
        return $this->state;
    }

    private function assertState(): void
    {
        $requiredParams = [
            'logger', 'serverSocketFactory', 'clientFactory'
        ];
        foreach ($requiredParams as $param) {
            if (!$this->state->{$param}) {
                throw InvalidStateException::fromParameter($param);
            }
        }
        if (empty($this->addressList)) {
            throw InvalidStateException::withHelp(
                'addressList',
                'No HTTP listen address configured. Set "http.address.default" or "http.socket.default" in storage/flyok.config.json (e.g. "0.0.0.0:8080" or a unix socket path), or pass --http-address / --http-socket during install.'
            );
        }
    }

    public function tune(mixed ...$args): void
    {
        $this->state = $this->state->cloneWith(...$args);
    }
}
