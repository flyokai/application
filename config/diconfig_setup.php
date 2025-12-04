<?php

/** @var \Flyokai\Application\Bootstrap\RootBootstrap $rootBootstrap */
/** @var \Flyokai\Application\Bootstrap\ModuleBootstrap $moduleBootstrap */

use Amp\Injector\Composition\CompositionOrdered;
use Flyokai\Application\Bootstrap\Registry as BootstrapRegistry;
use Flyokai\Application\Console\CommandLoader;
use Flyokai\Application\Console\InputDefinition\SetupInstall\BaseConfigTuner as InstallBaseConfigDefinitionTuner;
use Flyokai\Application\Console\InputDefinition\SetupInstall\DbConfigTuner as InstallDbConfigDefinitionTuner;
use Flyokai\Application\Console\InputDefinition\SetupInstall\DeployTuner as InstallDeployDefinitionTuner;
use Flyokai\Application\Console\InputDefinition\SetupInstall\CryptTuner as InstallCryptDefinitionTuner;
use Flyokai\Application\Console\InputDefinition\SetupInstall\HttpTuner as InstallHttpDefinitionTuner;
use Flyokai\Application\Console\Input\SetupInstall\BaseConfigTuner as InstallBaseConfigInputTuner;
use Flyokai\Application\Console\Input\SetupInstall\DbConfigTuner as InstallDbConfigInputTuner;
use Flyokai\Application\Console\Input\SetupInstall\DeployTuner as InstallDeployInputTuner;
use Flyokai\Application\Console\Input\SetupInstall\CryptTuner as InstallCryptInputTuner;
use Flyokai\Application\Console\Input\SetupInstall\HttpTuner as InstallHttpInputTuner;
use Flyokai\Application\Console\InputDefinition\SetupUpgrade\BaseTuner as UpgradeBaseDefinitionTuner;
use Flyokai\Application\Console\InputDefinition\SetupUpgrade\AdditionalTuner as UpgradeAdditionalDefinitionTuner;
use Flyokai\Application\Console\Input\SetupUpgrade\BaseTuner as UpgradeBaseInputTuner;
use Flyokai\Application\Console\Input\SetupUpgrade\AdditionalTuner as UpgradeAdditionalInputTuner;
use Flyokai\Application\Setup\DbStepHelper;
use Flyokai\Application\Setup\StepContainer;
use Symfony\Component\Console\Application as ConsoleApplication;
use Flyokai\Application\Console\Command\Setup\Install as InstallCommand;
use Flyokai\Application\Console\Command\Setup\Upgrade as UpgradeCommand;
use Flyokai\Application\Setup\Install\Init\InitConfig as InstallInitConfig;
use Flyokai\Application\Setup\Install\Db\AclTables as InstallDbAclTables;
use Flyokai\Application\Setup\Install\Prepare\DbStart as InstallPrepareDbStart;
use Flyokai\Application\Setup\Install\Finalize\DeployAssets as InstallFinalizeDeployAssets;
use Flyokai\Application\Setup\Install\Finalize\DbFinish as InstallFinalizeDbFinish;
use Flyokai\Application\Setup\Install\Finalize\Finish as InstallFinalizeFinish;
use Flyokai\Application\Setup\Upgrade\Init\Init as UpgradeInitInit;
use Flyokai\Application\Setup\Upgrade\Prepare\DbStart as UpgradePrepareDbStart;
use Flyokai\Application\Setup\Upgrade\Finalize\DbFinish as UpgradeFinalizeDbFinish;
use Flyokai\Application\Setup\Upgrade\Finalize\Finish as UpgradeFinalizeFinish;
use function Amp\Injector\{arguments, definitions, names, object, singleton, value};
use function Amp\Injector\{injectableFactory, compositionFactory, compositionItem};

$currentPackage = $rootBootstrap->currentPackage();

$diConfig = $rootBootstrap->getDiConfig();

$service = $diConfig->getService(...);
$definition = $diConfig->getDefinition(...);

$diConfig
    ->addService('setup:app', singleton(object(ConsoleApplication::class)))
    ->addService('setup:command:loader', singleton(object(CommandLoader::class)))
    ->addDefinition('setup:dbStepHelperFactory', injectableFactory(DbStepHelper::class))
    ->addDefinition('install:root', object(
        StepContainer::class,
        arguments(names()
            ->with('steps', compositionFactory(CompositionOrdered::selfFactory()))
        )
    ))
    ->addDefinition('install:init', object(
        StepContainer::class,
        arguments(names()
            ->with('steps', compositionFactory(CompositionOrdered::selfFactory()))
        )
    ))
    ->addDefinition('install:prepare', object(
        StepContainer::class,
        arguments(names()
            ->with('steps', compositionFactory(CompositionOrdered::selfFactory()))
        )
    ))
    ->addDefinition('install:db', object(
        StepContainer::class,
        arguments(names()
            ->with('steps', compositionFactory(CompositionOrdered::selfFactory(
                sorter: BootstrapRegistry::compositionSorter(...)
            )))
        )
    ))
    ->addDefinition('install:finalize', object(
        StepContainer::class,
        arguments(names()
            ->with('steps', compositionFactory(CompositionOrdered::selfFactory()))
        )
    ))
    ->addDefinition('upgrade:root', object(
        StepContainer::class,
        arguments(names()
            ->with('steps', compositionFactory(CompositionOrdered::selfFactory()))
        )
    ))
    ->addDefinition('upgrade:init', object(
        StepContainer::class,
        arguments(names()
            ->with('steps', compositionFactory(CompositionOrdered::selfFactory()))
        )
    ))
    ->addDefinition('upgrade:prepare', object(
        StepContainer::class,
        arguments(names()
            ->with('steps', compositionFactory(CompositionOrdered::selfFactory()))
        )
    ))
    ->addDefinition('upgrade:db', object(
        StepContainer::class,
        arguments(names()
            ->with('steps', compositionFactory(CompositionOrdered::selfFactory(
                sorter: BootstrapRegistry::compositionSorter(...)
            )))
        )
    ))
    ->addDefinition('upgrade:finalize', object(
        StepContainer::class,
        arguments(names()
            ->with('steps', compositionFactory(CompositionOrdered::selfFactory()))
        )
    ))
    ->addDefinition('install:prepare:dbStart', object(
        InstallPrepareDbStart::class,
        arguments(names()
            ->with('dbHelperFactory', $definition('setup:dbStepHelperFactory'))
        )
    ))
    ->addDefinition('upgrade:init:init', object(UpgradeInitInit::class))
    ->addDefinition('upgrade:prepare:dbStart', object(
        UpgradePrepareDbStart::class,
        arguments(names()
            ->with('dbHelperFactory', $definition('setup:dbStepHelperFactory'))
        )
    ))
    ->addDefinition("install:db:$currentPackage:aclTables", object(InstallDbAclTables::class))
    ->addSetupDbPackageStep($currentPackage)
    ->addCommandDefinitions('command:install', InstallCommand::class)
    ->addCommandDefinitions('command:upgrade', UpgradeCommand::class)
;

return [
    'aliases' => [
    ],

    'arguments' => [
        'setup:command:loader' => [
            'commands' => [
                'install' => $definition('command:install'),
                'upgrade' => $definition('command:upgrade')
            ]
        ],
        'command:install:definition:tuner' => [
            'items' => [
                'base-config' => compositionItem(object(InstallBaseConfigDefinitionTuner::class)),
                'db-config' => compositionItem(object(InstallDbConfigDefinitionTuner::class)),
                'crypt' => compositionItem(object(InstallCryptDefinitionTuner::class)),
                'deploy' => compositionItem(object(InstallDeployDefinitionTuner::class)),
                'http' => compositionItem(object(InstallHttpDefinitionTuner::class)),
            ]
        ],
        'command:install:input:tuner' => [
            'items' => [
                'base-config' => compositionItem(object(InstallBaseConfigInputTuner::class)),
                'db-config' => compositionItem(object(InstallDbConfigInputTuner::class)),
                'crypt' => compositionItem(object(InstallCryptInputTuner::class)),
                'deploy' => compositionItem(object(InstallDeployInputTuner::class)),
                'http' => compositionItem(object(InstallHttpInputTuner::class)),
            ]
        ],
        'command:upgrade:definition:tuner' => [
            'items' => [
                'base' => compositionItem(object(UpgradeBaseDefinitionTuner::class)),
                'additional' => compositionItem(object(UpgradeAdditionalDefinitionTuner::class)),
            ]
        ],
        'command:upgrade:input:tuner' => [
            'items' => [
                'base' => compositionItem(object(UpgradeBaseInputTuner::class)),
                'additional' => compositionItem(object(UpgradeAdditionalInputTuner::class)),
            ]
        ],
        'install:root' => [
            'steps' => [
                'init' => compositionItem($definition('install:init')),
                'prepare' => compositionItem($definition('install:prepare'), after: ['init']),
                'db' => compositionItem($definition('install:db'), after: ['prepare']),
                'finalize' => compositionItem($definition('install:finalize'), after: ['db'])
            ]
        ],
        'install:init' => [
            'steps' => [
                'initConfig' => compositionItem(object(InstallInitConfig::class)),
            ]
        ],
        'install:prepare' => [
            'steps' => [
                'dbStart' => compositionItem($definition('install:prepare:dbStart')),
            ]
        ],
        'install:finalize' => [
            'steps' => [
                'dbFinish' => compositionItem(
                    object(InstallFinalizeDbFinish::class)
                ),
                'deployAssets' => compositionItem(
                    object(InstallFinalizeDeployAssets::class),
                    before: ['finish'], after: ['dbFinish']
                ),
                'finish' => compositionItem(
                    object(InstallFinalizeFinish::class),
                    after: ['dbFinish']
                ),
            ]
        ],
        'upgrade:root' => [
            'steps' => [
                'init' => compositionItem($definition('upgrade:init')),
                'prepare' => compositionItem($definition('upgrade:prepare'), after: ['init']),
                'db' => compositionItem($definition('upgrade:db'), after: ['prepare']),
                'finalize' => compositionItem($definition('upgrade:finalize'), after: ['db'])
            ]
        ],
        'upgrade:init' => [
            'steps' => [
                'init' => compositionItem($definition('upgrade:init:init')),
            ]
        ],
        'upgrade:prepare' => [
            'steps' => [
                'dbStart' => compositionItem($definition('upgrade:prepare:dbStart')),
            ]
        ],
        'upgrade:finalize' => [
            'steps' => [
                'dbFinish' => compositionItem(
                    object(UpgradeFinalizeDbFinish::class)
                ),
                'finish' => compositionItem(
                    object(UpgradeFinalizeFinish::class),
                    after: ['dbFinish']
                ),
            ]
        ],
        "install:db:$currentPackage" => [
            'steps' => [
                "aclTables" => compositionItem($definition("install:db:$currentPackage:aclTables")),
            ]
        ],
        /*"upgrade:db:$currentPackage" => [
            'steps' => [
            ]
        ],*/
    ],

    'definitions' => [
    ],

    'runtimeDefinitions' => [
    ]
];
