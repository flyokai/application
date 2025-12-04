<?php

/** @var \Flyokai\Application\Bootstrap\RootBootstrap $rootBootstrap */
/** @var \Flyokai\Application\Bootstrap\ModuleBootstrap $moduleBootstrap */

use Flyokai\Application\Controller;
use Flyokai\Application\Http\Controller\Authorization as ControllerAuth;
use Flyokai\Application\Http\Controller\Authorization\AyeAuth as ControllerAuthImpl;
use Flyokai\Application\Http\Controller\HandlerGuard as ControllerGuard;
use Flyokai\Application\Http\Controller\HandlerGuardImpl as ControllerGuardImpl;
use Flyokai\Application\Http\RouterBuilderImpl;
use Flyokai\Application\Http\ServerBuilderImpl;
use Flyokai\Application\Http\ServerRunnerImpl;
use Flyokai\Application\Http\ServerRunner\Config as ServerRunnerConfig;
use function Amp\Injector\{arguments, definitions, names, object, singleton, value};
use function Amp\Injector\{injectableFactory, compositionFactory, compositionItem};

$diConfig = $rootBootstrap->getDiConfig();
$diConfig
    ->addService('httpServerRunner:default', singleton(object(ServerRunnerImpl::class), true))
    ->addService('httpServerRunner:config:default', singleton(object(ServerRunnerConfig::class)))
    ->addService('httpServerBuilder:default', singleton(object(ServerBuilderImpl::class)))
    ->addService('httpRouterBuilder:default', singleton(object(RouterBuilderImpl::class)))
;

return [
    'aliases' => [
        ControllerGuard::class => ControllerGuardImpl::class,
        ControllerAuth::class => ControllerAuthImpl::class
    ],

    'arguments' => [
    ],

    'definitions' => [
        Controller\Ping::class => object(Controller\Ping::class),
        Controller\MyIp::class => object(Controller\MyIp::class),
    ],

    'runtimeDefinitions' => [
    ]
];
