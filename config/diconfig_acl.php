<?php

/** @var \Flyokai\Application\Bootstrap\RootBootstrap $rootBootstrap */
/** @var \Flyokai\Application\Bootstrap\ModuleBootstrap $moduleBootstrap */

use Amp\Injector\Composition\CompositionOrdered;
use Flyokai\Application\Acl\AclProvider;
use Flyokai\Application\Acl\Builder as AclBuilder;
use Flyokai\Application\Acl\Builder\LaminasState;
use Flyokai\Application\Acl\Resource\Input;
use Flyokai\Application\Acl\Tuner\DefaultRole as DefaultRoleAclTuner;
use Flyokai\Application\Acl\Tuner\Resource as ResourceAclTuner;
use Flyokai\Generic\TunerContainer;
use function Amp\Injector\{arguments, names, object, singleton};
use function Amp\Injector\{compositionFactory, compositionItem, injectableFactory};

$diConfig = $rootBootstrap->getDiConfig();

$service = $diConfig->getService(...);
$definition = $diConfig->getDefinition(...);

$diConfig
    ->addDefinition('acl:resource:input', object(Input::class))
    ->addDefinition('acl:builder:tuner', object(
        TunerContainer::class,
        arguments(names()
            ->with('items', compositionFactory(CompositionOrdered::selfFactory()))
        )
    ))
    ->addDefinition('acl:builder', object(
        AclBuilder::class,
        arguments(names()
            ->with('stateFactory', injectableFactory(LaminasState::class))
            ->with('tuner', $definition('acl:builder:tuner'))
        )
    ))
    ->addService(AclProvider::class, singleton(object(
        AclProvider::class,
        arguments(names()
            ->with('builder', $definition('acl:builder'))
        )
    )))
;

return [
    'aliases' => [
    ],

    'arguments' => [
        'acl:builder:tuner' => [
            'items' => [
                'resource' => compositionItem(object(
                    ResourceAclTuner::class,
                    arguments(names()
                        ->with('input', $definition('acl:resource:input'))
                    )
                )),
                'defaultRole' => compositionItem(object(
                    DefaultRoleAclTuner::class
                ))
            ]
        ]
    ],

    'definitions' => [
    ],

    'runtimeDefinitions' => [
    ]
];
