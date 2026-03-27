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
use Flyokai\Application\Bootstrap\Type\Web as TypeWeb;

class WebBootstrap implements ModuleBootstrap, TypeWeb
{
    public function init(RootBootstrap $rootBootstrap): void
    {
        $rootBootstrap->addDiConfigFile(__DIR__ . '/../config/diconfig_web.php', $this);
    }

    public function bootstrap(AmpApplication $application): void
    {
        $container = $application->getContainer();
        $routes = [
            ['GET', 'flyok-app/ping', $container->get(Controller\Ping::class)],
            ['GET', 'flyok-app/myip', $container->get(Controller\MyIp::class)],
        ];

        /** @var ServerRunnerConfig $serverRunnerConfig */
        $serverRunnerConfig = $container->get('httpServerRunner:config:default');

        /** @var LoggerInterface $logger */
        $logger = $container->get(LoggerInterface::class);

        /** @var ServerBuilder $serverBuilder */
        $serverBuilder = $container->get('httpServerBuilder:default');

        /** @var RouterBuilder $routerBuilder */
        $routerBuilder = $container->get('httpRouterBuilder:default');

        $this->setupHttpBuilders($serverBuilder, $routerBuilder, $logger);

        foreach ($routes as $route) {
            $routerBuilder->addRoute(...$route);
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
