<?php

/** @var \Flyokai\Application\Bootstrap\RootBootstrap $rootBootstrap */
/** @var \Flyokai\Application\Bootstrap\ModuleBootstrap $moduleBootstrap */

use Amp\Cache\AtomicCache;
use Amp\Cache\LocalCache;
use Amp\Serialization\JsonSerializer;
use Amp\Sync\LocalKeyedMutex;
use function Amp\Injector\{arguments, definitions, names, object, singleton, value};
use function Amp\Injector\{injectableFactory, compositionFactory, compositionItem};
use Monolog\Processor\PsrLogMessageProcessor;
use Flyokai\Application\DB\ConnectionPool;
use Flyokai\ApplicationCore\DB\ConnectionPool as CoreConnectionPool;
use Flyokai\Application\DB\InfraConnectionPool;
use Flyokai\ApplicationCore\DB\InfraConnectionPool as CoreInfraConnectionPool;
use Flyokai\Application\DB\AmpConnectionPool;
use Flyokai\Application\DB\AsyncPdoConnectionPool;
use Flyokai\Application\DB\AsyncMysqliConnectionPool;
use Flyokai\Application\DB\InfraAsyncMysqliConnectionPool;
use Flyokai\Application\DB\TwoLevelConnectionPool;
use Flyokai\Application\DB\Config as DbConfig;
use Flyokai\Application\DB\DefaultConfig as DefaultDbConfig;
use Flyokai\Application\DB\InfraConfig;
use Flyokai\Application\DB\InfraDefaultConfig;
use Psr\Log\LoggerInterface;
use Flyokai\Application\Application\Logger\StreamHandler as LoggerStreamHandler;
use Flyokai\Application\Application\Logger as ApplicationLogger;
use Amp\Log\ConsoleFormatter;
use Flyokai\Application\Acl\RoleRepository as AclRoleRepository;
use Flyokai\Application\Acl\RoleRepositoryImpl as AclRoleRepositoryImpl;
use Flyokai\Application\Acl\RoleManagement as AclRoleManagement;
use Flyokai\Application\Acl\RoleManagementImpl as AclRoleManagementImpl;
use Flyokai\Application\Application\Crypt\Hash as CryptHash;
use Flyokai\Application\Application\Crypt\HashImpl as CryptHashImpl;
use Flyokai\Application\Application\Cache as AppCache;
use Flyokai\Application\Application\CacheImpl as AppCacheImpl;
use Flyokai\Application\Application\DtoExtensionRegistry;
use Flyokai\Application\Application\RepositoryContainer;
use Flyokai\Application\Dto\Acl\Role as AclRoleDto;
use Amp\Injector\Composition\CompositionOrdered;

if (!defined('FLYOK_BP')) {
    throw new \RuntimeException('FLYOK_BP constant is not defined.');
}

$diConfig = $rootBootstrap->getDiConfig();
$service = $diConfig->getService(...);
$definition = $diConfig->getDefinition(...);
$diConfig
    ->addService(DbConfig::class, singleton(object(DefaultDbConfig::class)))
    ->addService(InfraConfig::class, singleton(object(InfraDefaultConfig::class)))
    ->addService(AmpConnectionPool::class, singleton(object(AmpConnectionPool::class)))
    ->addService(AsyncPdoConnectionPool::class, singleton(object(AsyncPdoConnectionPool::class)))
    ->addService(AsyncMysqliConnectionPool::class, singleton(object(AsyncMysqliConnectionPool::class)))
    ->addService(InfraAsyncMysqliConnectionPool::class, singleton(object(InfraAsyncMysqliConnectionPool::class)))
    ->addService(TwoLevelConnectionPool::class, singleton(object(TwoLevelConnectionPool::class)))
    ->addService(AclRoleRepositoryImpl::class, singleton(object(AclRoleRepositoryImpl::class)))
    ->addService(AclRoleManagementImpl::class, singleton(object(AclRoleManagementImpl::class)))
    ->addService(RepositoryContainer::class, singleton(object(RepositoryContainer::class)))
    ->addService(CryptHashImpl::class, singleton(object(CryptHashImpl::class)))
    ->addService(JsonSerializer::class, singleton(value(JsonSerializer::withAssociativeArrays())))
    ->addService(AppCache::class, singleton(object(AppCacheImpl::class)))
    ->addService(DtoExtensionRegistry::class, singleton(object(
        DtoExtensionRegistry::class,
        arguments(names()
            ->with('extensions', compositionFactory(CompositionOrdered::selfFactory()))
        )
    )))
;

$streamHandlerDefinition = singleton(object(
    LoggerStreamHandler::class
));

/*$sortedComposDefinitions = definitions()
    ->with(object(
        CompositionItem::class,
        arguments()->with(names()
            ->with('after', value(['bar']))
            ->with('value', object(BazImpl::class))
        )
    ), 'baz')
;*/

return [
    'aliases' => [
        LoggerInterface::class => ApplicationLogger::class,
        //ConnectionPool::class => AmpConnectionPool::class,
        //ConnectionPool::class => AsyncPdoConnectionPool::class,
        ConnectionPool::class => AsyncMysqliConnectionPool::class,
        CoreConnectionPool::class => AsyncMysqliConnectionPool::class,
        // Cluster's own `flyok_*` infra DB — independent of db.connection.active. See
        // Flyokai\ApplicationCore\DB\InfraConnectionPool for the rationale.
        InfraConnectionPool::class => InfraAsyncMysqliConnectionPool::class,
        CoreInfraConnectionPool::class => InfraAsyncMysqliConnectionPool::class,
        //ConnectionPool::class => TwoLevelConnectionPool::class,
        AclRoleManagement::class => AclRoleManagementImpl::class,
        AclRoleRepository::class => AclRoleRepositoryImpl::class,
        CryptHash::class  => CryptHashImpl::class,
    ],

    'arguments' => [
        TwoLevelConnectionPool::class => [
            'firstPool' => $service(AsyncMysqliConnectionPool::class),
            'secondPool' => $service(AmpConnectionPool::class),
        ],
        LoggerStreamHandler::class => [
            'formatter' => new ConsoleFormatter,
            'processors' => [
                'default' => value(new PsrLogMessageProcessor)
            ]
        ],
        ApplicationLogger::class => [
            'name' => $rootBootstrap->applicationType->buildName($rootBootstrap->name),
            'handlers' => [
                'default' => $streamHandlerDefinition
            ]
        ],
        RepositoryContainer::class => [
            'repositories' => [
                AclRoleDto::entityType() => $service(AclRoleRepositoryImpl::class),
            ]
        ]
        /*CompositionContainerImpl::class => [
            'sortedComposition' => compositionFactory(CompositionOrdered::selfFactory(), $sortedComposDefinitions),
        ]*/
    ],

    'definitions' => [
        ApplicationLogger::class => singleton(object(ApplicationLogger::class)),
        LoggerStreamHandler::class => $streamHandlerDefinition,
    ],

    'runtimeDefinitions' => [
    ]
];
