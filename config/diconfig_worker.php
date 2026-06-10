<?php

/** @var \Flyokai\Application\Bootstrap\RootBootstrap $rootBootstrap */
/** @var \Flyokai\Application\Bootstrap\ModuleBootstrap $moduleBootstrap */

use function Amp\Injector\{arguments, definitions, names, object, singleton, value};
use function Amp\Injector\{injectableFactory, compositionFactory, compositionItem};
use Flyokai\Application\Console\CommandLoader;
use Symfony\Component\Console\Application as ConsoleApplication;
use Flyokai\Application\Console\Command\Worker\Start as WorkerStartCommand;
use Flyokai\Application\Console\InputDefinition\WorkerStart\BaseTuner as WorkerStartDefinitionBaseTuner;
use Flyokai\Application\Console\Input\WorkerStart\BaseTuner as WorkerStartInputBaseTuner;
use Flyokai\Application\Console\Execution\WorkerStart\Base as WorkerStartExecutionBase;
use Flyokai\Application\Console\Execution\WorkerStart\MessageProcessor as WorkerStartExecutionMessageProcessor;
use Flyokai\Application\Console\Execution\WorkerStart\HttpStart as WorkerStartExecutionStart;
use Flyokai\Application\Cluster\Worker\MessageProcessor as WorkerMessageProcessor;
use Flyokai\Application\Cluster\Worker\MessageProcessorImpl as WorkerMessageProcessorImpl;
use Flyokai\Application\Cluster\Worker\Channel\MessageHandler as WorkerMessageHandler;
use Flyokai\Application\Cluster\Worker\Channel\RootRequestHandler as
    WorkerMessageRequestHandler;
use Flyokai\Application\Cluster\Channel\Request as ChannelRequest;
use Flyokai\Application\Cluster\Worker\Channel\RequestHandler as WorkerChannelRequestHandler;
use Flyokai\Application\Acl\RoleRepository as AclRoleRepository;
use Flyokai\Application\Cluster\Repository\AclRoleRepository as ClusterAclRoleRepository;
use Flyokai\Application\Application\RepositoryContainer;
use Flyokai\Application\Dto\Acl\Role as AclRoleDto;

$diConfig = $rootBootstrap->getDiConfig();

$service = $diConfig->getService(...);
$definition = $diConfig->getDefinition(...);

$diConfig
    ->addService('worker:app', singleton(object(ConsoleApplication::class)))
    ->addService('worker:command:loader', singleton(object(CommandLoader::class)))
    ->addService(
        WorkerMessageProcessorImpl::class,
        singleton(object(WorkerMessageProcessorImpl::class))
    )
    ->addService(
        WorkerMessageHandler::class,
        singleton(object(WorkerMessageHandler::class))
    )
    ->addService(
        WorkerMessageRequestHandler::class,
        singleton(object(WorkerMessageRequestHandler::class))
    )
    ->addService(ClusterAclRoleRepository::class, singleton(object(ClusterAclRoleRepository::class)))
    ->addCommandDefinitions('command:worker-start', WorkerStartCommand::class)
;

return [
    'aliases' => [
        WorkerMessageProcessor::class => WorkerMessageProcessorImpl::class,
        AclRoleRepository::class => ClusterAclRoleRepository::class,
    ],

    'arguments' => [
        'worker:command:loader' => [
            'commands' => [
                'worker:start' => $definition('command:worker-start'),
            ]
        ],
        'command:worker-start:definition:tuner' => [
            'items' => [
                'base' => compositionItem(object(WorkerStartDefinitionBaseTuner::class)),
            ]
        ],
        'command:worker-start:input:tuner' => [
            'items' => [
                'base' => compositionItem(object(WorkerStartInputBaseTuner::class)),
            ]
        ],
        'command:worker-start:execution' => [
            'items' => [
                'base' => compositionItem(object(WorkerStartExecutionBase::class)),
                'start' => compositionItem(object(WorkerStartExecutionStart::class), after: ['base']),
                'messageProcessor' => compositionItem(object(
                    WorkerStartExecutionMessageProcessor::class),
                    after: ['start']
                ),
            ]
        ],
        WorkerMessageProcessorImpl::class => [
            'handlers' => [
                WorkerMessageHandler::class => $service(WorkerMessageHandler::class),
            ]
        ],
        WorkerMessageHandler::class => [
            'requestHandler' => $service(WorkerMessageRequestHandler::class),
            'dispatcherFactory' => injectableFactory(\Flyokai\AmpChannelDispatcher\Dispatcher::class)
        ],
        WorkerMessageRequestHandler::class => [
            'handlers' => [
                ChannelRequest\Ping::class => object(
                    WorkerChannelRequestHandler\PingHandler::class
                )
            ]
        ],
        RepositoryContainer::class => [
            'repositories' => [
                AclRoleDto::entityType() => $service(ClusterAclRoleRepository::class),
            ]
        ]
    ],

    'definitions' => [
    ],

    'runtimeDefinitions' => [
    ]
];
