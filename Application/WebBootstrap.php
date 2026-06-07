<?php

namespace Flyokai\Application\Application;

use Amp\Cluster\Cluster;
use Amp\Http\Server\Driver\SocketClientFactory;
use Amp\Injector\Application as AmpApplication;
use Psr\Log\LoggerInterface;
use Flyokai\Application\Bootstrap\Bootstrap as RootBootstrap;
use Flyokai\Application\Bootstrap\ModuleBootstrap;
use Flyokai\Application\Controller;
use Flyokai\Application\Http\RouterBuilder;
use Flyokai\Application\Http\ServerBuilder;
use Flyokai\Application\Http\ServerRunner\Config as ServerRunnerConfig;
use Flyokai\ApplicationCore\Http\WebRouteRegistry;
use Flyokai\Application\Bootstrap\Type\Web as TypeWeb;

class WebBootstrap implements ModuleBootstrap, TypeWeb
{
    public function init(RootBootstrap $rootBootstrap): void
    {
        $rootBootstrap->addDiConfigFile(__DIR__ . '/../config/diconfig_web.php', $this);
        $rootBootstrap->addWebRoutes([
            ['GET', 'flyok-app/ping', Controller\Ping::class],
            ['GET', 'flyok-app/myip', Controller\MyIp::class],
        ]);
    }

    public function bootstrap(AmpApplication $application): void
    {
        $container = $application->getContainer();

        /** @var ServerRunnerConfig $serverRunnerConfig */
        $serverRunnerConfig = $container->get('httpServerRunner:config:default');

        /** @var LoggerInterface $logger */
        $logger = $container->get(LoggerInterface::class);

        /** @var ServerBuilder $serverBuilder */
        $serverBuilder = $container->get('httpServerBuilder:default');

        /** @var RouterBuilder $routerBuilder */
        $routerBuilder = $container->get('httpRouterBuilder:default');

        /** @var WebRouteRegistry $routeRegistry */
        $routeRegistry = $container->get('webRouteRegistry:default');

        $this->setupHttpBuilders($serverBuilder, $routerBuilder, $logger);

        foreach ($routeRegistry->routes() as $route) {
            $routerBuilder->addRoute(
                $route['method'],
                $route['uri'],
                $container->get($route['controller'])
            );
        }

        $serverRunnerConfig->tune(
            routerBuilder: $routerBuilder,
            serverBuilder: $serverBuilder,
        );

    }

    private function setupHttpBuilders(
        ServerBuilder $serverBuilder,
        RouterBuilder $routerBuilder,
        LoggerInterface $logger
    ): void {
        $serverBuilder->tune(
            logger: $logger,
            serverSocketFactory: Cluster::getServerSocketFactory(),
            clientFactory: new SocketClientFactory($logger)
        );
        $routerBuilder->tune(
            logger: $logger
        );
    }
}
