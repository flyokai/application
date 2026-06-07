<?php

namespace Flyokai\Application\Http;

use Amp\Http\Server\RequestHandler;
use Amp\Injector\Meta\ParameterAttribute\FactoryParameter;
use Flyokai\Application\Http\Controller\HandlerGuard;
use Flyokai\Application\Http\RouterBuilder\InvalidStateException;
use Flyokai\Application\Http\RouterBuilder\State;
use Amp\Http\Server\Router;

class RouterBuilderImpl implements RouterBuilder
{
    /**
     * @var array<int, array<string, mixed>>
     */
    private array $routes = [];

    /**
     * @param \Closure(RequestHandler): HandlerGuard $guardHandlerFactory
     * @param State $state
     */
    public function __construct(
        #[FactoryParameter(HandlerGuard::class)] private \Closure $guardHandlerFactory,
        private State                                             $state = new State
    ) {
    }

    public function addRoute(string|array $method, string $uri, RequestHandler $requestHandler): self
    {
        $this->routes[] = [
            'method' => $method,
            'uri' => $uri,
            'requestHandler' => ($this->guardHandlerFactory)($requestHandler)
        ];
        return $this;
    }

    /**
     * @return RequestHandler
     */
    public function build(): RequestHandler
    {
        $this->assertState();
        $router = new Router(...$this->state->children());
        foreach ($this->routes as $routeInfo) {
            $methods = !is_array($routeInfo['method']) ? [$routeInfo['method']] : $routeInfo['method'];
            foreach ($methods as $method) {
                $routeInfo['method'] = $method;
                $router->addRoute(...$routeInfo);
            }
        }
        return $router;
    }

    private function assertState(): void
    {
        $requiredParams = [
            'logger', 'httpServer', 'errorHandler'
        ];
        foreach ($requiredParams as $param) {
            if (!$this->state->{$param}) {
                throw InvalidStateException::fromParameter($param);
            }
        }
    }

    public function tune(mixed ...$args): void
    {
        $this->state = $this->state->cloneWith(...$args);
    }
}
