<?php

/** @var \Flyokai\Application\Bootstrap\RootBootstrap $rootBootstrap */
/** @var \Flyokai\Application\Bootstrap\ModuleBootstrap $moduleBootstrap */

use Amp\Injector\Composition\CompositionOrdered;
use function Amp\Injector\{arguments, definitions, names, object, singleton, value};
use function Amp\Injector\{injectableFactory, compositionFactory, compositionItem};
use Flyokai\Application\Console\CommandLoader;
use Symfony\Component\Console\Application as ConsoleApplication;
use Flyokai\Application\Console\Command\Cluster\Start as StartCommand;
use Flyokai\Application\Console\Command\Cluster\Restart as RestartCommand;
use Flyokai\Application\Console\Command\Cluster\Stop as StopCommand;
use Flyokai\Application\Console\InputDefinition\ClusterStart\BaseTuner as StartDefinitionBaseTuner;
use Flyokai\Application\Console\Input\ClusterStart\BaseTuner as StartInputBaseTuner;
use Flyokai\Application\Console\Execution\ClusterStart\Base as StartExecutionBase;
use Flyokai\Application\Console\Execution\ClusterStart\MessageProcessor as StartExecutionMessageProcessor;
use Flyokai\Application\Console\Execution\ClusterStart\Start as StartExecutionStart;
use Flyokai\Application\Console\Execution\ClusterStart\InitWatcher as StartExecutionInitWatcher;
use Flyokai\Application\Console\InputDefinition\ClusterRestart\BaseTuner as RestartDefinitionBaseTuner;
use Flyokai\Application\Console\Input\ClusterRestart\BaseTuner as RestartInputBaseTuner;
use Flyokai\Application\Console\Execution\ClusterRestart\Base as RestartExecutionBase;
use Flyokai\Application\Console\InputDefinition\ClusterStop\BaseTuner as StopDefinitionBaseTuner;
use Flyokai\Application\Console\Input\ClusterStop\BaseTuner as StopInputBaseTuner;
use Flyokai\Application\Console\Execution\ClusterStop\Base as StopExecutionBase;
use Flyokai\Application\Cluster\Watcher\MessageProcessor as WatcherMessageProcessor;
use Flyokai\Application\Cluster\Watcher\MessageProcessorImpl as WatcherMessageProcessorImpl;
use Flyokai\Application\Cluster\Watcher\Channel\MessageHandler as WatcherMessageHandler;
use Flyokai\Application\Cluster\Watcher\Channel\RootRequestHandler as
    WatcherMessageRequestHandler;
use Flyokai\Application\Cluster\Channel\Request as ChannelRequest;
use Flyokai\Application\Cluster\Watcher\Channel\RequestHandler as WatcherChannelRequestHandler;
use Flyokai\Application\Acl\RoleRepository as AclRoleRepository;
use Flyokai\Application\Acl\RoleRepositoryImpl as AclRoleRepositoryImpl;
use Flyokai\Application\Acl\RoleRepositoryCached as AclRoleRepositoryCached;
use Flyokai\Application\Application\RepositoryCache;
use Flyokai\Application\Application\RepositoryContainer;
use Flyokai\Application\Dto\Acl\Role as AclRoleDto;

$diConfig = $rootBootstrap->getDiConfig();

$service = $diConfig->getService(...);
$definition = $diConfig->getDefinition(...);

$diConfig
    ->addService('cluster:app', singleton(object(ConsoleApplication::class)))
    ->addService('cluster:command:loader', singleton(object(CommandLoader::class)))
    ->addService(
        WatcherMessageProcessorImpl::class,
        singleton(object(WatcherMessageProcessorImpl::class))
    )
    ->addService(
        WatcherMessageHandler::class,
        singleton(object(WatcherMessageHandler::class))
    )
    ->addService(
        WatcherMessageRequestHandler::class,
        singleton(object(WatcherMessageRequestHandler::class))
    )
    ->addService(
        AclRoleRepositoryCached::class,
        singleton(object(
            AclRoleRepositoryCached::class,
            arguments(names()
                ->with('repository', $service(AclRoleRepositoryImpl::class))
                ->with('cache', object(RepositoryCache::class,
                    arguments(names()
                        ->with('entityType', value(AclRoleDto::entityType()))
                    )
                ))
            )
        ))
    )
    ->addCommandDefinitions('command:start', StartCommand::class)
    ->addCommandDefinitions('command:restart', RestartCommand::class)
    ->addCommandDefinitions('command:stop', StopCommand::class)
;

return [
    'aliases' => [
        WatcherMessageProcessor::class => WatcherMessageProcessorImpl::class,
        AclRoleRepository::class => AclRoleRepositoryCached::class,
    ],

    'arguments' => [
        'cluster:command:loader' => [
            'commands' => [
                'start' => $definition('command:start'),
                'restart' => $definition('command:restart'),
                'stop' => $definition('command:stop')
            ]
        ],
        'command:start:definition:tuner' => [
            'items' => [
                'base' => compositionItem(object(StartDefinitionBaseTuner::class)),
            ]
        ],
        'command:start:input:tuner' => [
            'items' => [
                'base' => compositionItem(object(StartInputBaseTuner::class)),
            ]
        ],
        'command:start:execution' => [
            'items' => [
                'base' => compositionItem(object(StartExecutionBase::class)),
                'initWatcher' => compositionItem(
                    object(StartExecutionInitWatcher::class),
                    before: ['start'],
                    after: ['base'],
                ),
                'start' => compositionItem(object(StartExecutionStart::class), after: ['base']),
                'messageProcessor' => compositionItem(
                    object(StartExecutionMessageProcessor::class),
                    after: ['start']
                ),
            ]
        ],

        'command:restart:definition:tuner' => [
            'items' => [
                'base' => compositionItem(object(RestartDefinitionBaseTuner::class)),
            ]
        ],
        'command:restart:input:tuner' => [
            'items' => [
                'base' => compositionItem(object(RestartInputBaseTuner::class)),
            ]
        ],
        'command:restart:execution' => [
            'items' => [
                'base' => compositionItem(object(RestartExecutionBase::class)),
            ]
        ],

        'command:stop:definition:tuner' => [
            'items' => [
                'base' => compositionItem(object(StopDefinitionBaseTuner::class)),
            ]
        ],
        'command:stop:input:tuner' => [
            'items' => [
                'base' => compositionItem(object(StopInputBaseTuner::class)),
            ]
        ],
        'command:stop:execution' => [
            'items' => [
                'base' => compositionItem(object(StopExecutionBase::class)),
            ]
        ],
        WatcherMessageProcessorImpl::class => [
            'handlers' => [
                WatcherMessageHandler::class => $service(WatcherMessageHandler::class),
            ]
        ],
        WatcherMessageHandler::class => [
            'requestHandler' => $service(WatcherMessageRequestHandler::class),
            'dispatcherFactory' => injectableFactory(\Flyokai\AmpChannelDispatcher\Dispatcher::class)
        ],
        WatcherMessageRequestHandler::class => [
            'handlers' => [
                ChannelRequest\Ping::class => object(
                    WatcherChannelRequestHandler\PingHandler::class
                ),
                ChannelRequest\RepositoryIdCandidates::class => object(
                    WatcherChannelRequestHandler\RepositoryIdCandidatesHandler::class
                ),
                ChannelRequest\RepositoryGet::class => object(
                    WatcherChannelRequestHandler\RepositoryGetHandler::class
                ),
                ChannelRequest\RepositorySave::class => object(
                    WatcherChannelRequestHandler\RepositorySaveHandler::class
                ),
                ChannelRequest\RepositoryBulkSave::class => object(
                    WatcherChannelRequestHandler\RepositoryBulkSaveHandler::class
                ),
                ChannelRequest\RepositoryDelete::class => object(
                    WatcherChannelRequestHandler\RepositoryDeleteHandler::class
                ),
            ]
        ],
        RepositoryContainer::class => [
            'repositories' => [
                AclRoleDto::entityType() => $service(AclRoleRepositoryCached::class),
            ]
        ]
    ],

    'definitions' => [
    ],

    'runtimeDefinitions' => [
    ]
];
