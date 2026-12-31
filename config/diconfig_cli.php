<?php

/** @var \Flyokai\Application\Bootstrap\RootBootstrap $rootBootstrap */
/** @var \Flyokai\Application\Bootstrap\ModuleBootstrap $moduleBootstrap */

use Flyokai\Application\Console\Command\Acl\RoleCreate as AclRoleCreateCommand;
use Flyokai\Application\Console\Command\Acl\RoleDelete as AclRoleDeleteCommand;
use Flyokai\Application\Console\CommandLoader;
use Symfony\Component\Console\Application as ConsoleApplication;
use Flyokai\Application\Console\Command\Http\ServerStart as HttpServerStartCommand;
use Flyokai\Application\Console\Command\Http\ServerRestart as HttpServerRestartCommand;
use Flyokai\Application\Console\Command\Http\ServerStop as HttpServerStopCommand;
use Flyokai\Application\Console\Command\Ping as PingCommand;
use Flyokai\Application\Console\Command\Doctor as DoctorCommand;
use function Amp\Injector\{arguments, definitions, names, object, singleton, value};
use function Amp\Injector\{injectableFactory, compositionFactory, compositionItem};
use Flyokai\Application\Console\InputDefinition\AclRoleCreate\BaseTuner as AclRoleCreateDefinitionBaseTuner;
use Flyokai\Application\Console\Input\AclRoleCreate\BaseTuner as AclRoleCreateInputBaseTuner;
use Flyokai\Application\Console\Execution\AclRoleCreate\Base as AclRoleCreateExecutionBase;
use Flyokai\Application\Console\InputDefinition\AclRoleDelete\BaseTuner as AclRoleDeleteDefinitionBaseTuner;
use Flyokai\Application\Console\Execution\AclRoleDelete\Base as AclRoleDeleteExecutionBase;

$diConfig = $rootBootstrap->getDiConfig();

$service = $diConfig->getService(...);
$definition = $diConfig->getDefinition(...);

$diConfig
    ->addService('cli:app', singleton(object(ConsoleApplication::class)))
    ->addService('cli:command:loader', singleton(object(CommandLoader::class)))
    ->addCommandDefinitions('command:acl-role-create', AclRoleCreateCommand::class)
    ->addCommandDefinitions('command:acl-role-delete', AclRoleDeleteCommand::class)
;

return [
    'aliases' => [
    ],

    'arguments' => [
        'cli:command:loader' => [
            'commands' => [
                'http:start' => injectableFactory(HttpServerStartCommand::class),
                'http:restart' => injectableFactory(HttpServerRestartCommand::class),
                'http:stop' => injectableFactory(HttpServerStopCommand::class),
                'acl:role:create' => $definition('command:acl-role-create'),
                'acl:role:delete' => $definition('command:acl-role-delete'),
                'ping' => injectableFactory(PingCommand::class,),
                'doctor' => injectableFactory(DoctorCommand::class,),
            ]
        ],

        'command:acl-role-create:definition:tuner' => [
            'items' => [
                'base' => compositionItem(object(AclRoleCreateDefinitionBaseTuner::class)),
            ]
        ],
        'command:acl-role-create:input:tuner' => [
            'items' => [
                'base' => compositionItem(object(AclRoleCreateInputBaseTuner::class)),
            ]
        ],
        'command:acl-role-create:execution' => [
            'items' => [
                'base' => compositionItem(object(AclRoleCreateExecutionBase::class)),
            ]
        ],

        'command:acl-role-delete:definition:tuner' => [
            'items' => [
                'base' => compositionItem(object(AclRoleDeleteDefinitionBaseTuner::class)),
            ]
        ],
        'command:acl-role-delete:execution' => [
            'items' => [
                'base' => compositionItem(object(AclRoleDeleteExecutionBase::class)),
            ]
        ],
    ],

    'definitions' => [
    ],

    'runtimeDefinitions' => [
    ]
];
