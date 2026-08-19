<?php

/** @var \Flyokai\Application\Bootstrap\RootBootstrap $rootBootstrap */
/** @var \Flyokai\Application\Bootstrap\ModuleBootstrap $moduleBootstrap */

use Flyokai\DbSchema\Setup\Step\ApplySchema;
use function Amp\Injector\{compositionItem, object};

$diConfig = $rootBootstrap->getDiConfig();
$definition = $diConfig->getDefinition(...);

$diConfig
    ->addDefinition('setup:db-schema:apply', object(ApplySchema::class))
;

return [
    'aliases' => [],

    'arguments' => [
        'install:root' => [
            'steps' => [
                'dbSchema' => compositionItem(
                    $definition('setup:db-schema:apply'),
                    after: ['db'],
                    before: ['finalize'],
                ),
            ],
        ],
        'upgrade:root' => [
            'steps' => [
                'dbSchema' => compositionItem(
                    $definition('setup:db-schema:apply'),
                    after: ['db'],
                    before: ['finalize'],
                ),
            ],
        ],
    ],

    'definitions' => [],

    'runtimeDefinitions' => [],
];
