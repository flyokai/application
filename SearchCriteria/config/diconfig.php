<?php

/** @var \Flyokai\Application\Bootstrap\RootBootstrap $rootBootstrap */
/** @var \Flyokai\Application\Bootstrap\ModuleBootstrap $moduleBootstrap */

use Flyokai\DbSchema\Discovery\SchemaDiscovery;
use Flyokai\DbSchema\Model\SchemaModel;
use Flyokai\SearchCriteria\Compiler\SearchCompiler;
use Flyokai\SearchCriteria\Compiler\Stage\BaseColumnValidator;
use Flyokai\SearchCriteria\Compiler\Stage\CriteriaJsonNormalizer;
use Flyokai\SearchCriteria\Compiler\Stage\CriteriaMapper;
use Flyokai\SearchCriteria\Compiler\Stage\FieldCollector;
use Flyokai\SearchCriteria\Compiler\Stage\JoinResolver;
use Flyokai\SearchCriteria\Compiler\Stage\SelectCompiler;
use Flyokai\SearchCriteria\Operator\OperatorRegistry;
use function Amp\Injector\{factory, object, singleton};

$diConfig = $rootBootstrap->getDiConfig();
$service = $diConfig->getService(...);
$definition = $diConfig->getDefinition(...);

$diConfig
    ->addService(SchemaModel::class, singleton(factory(fn () => (new SchemaDiscovery())->discoverFromModules(\Flyokai\Application\Bootstrap\Registry::modules()))))
    ->addService(CriteriaJsonNormalizer::class, singleton(object(CriteriaJsonNormalizer::class)))
    ->addService(CriteriaMapper::class, singleton(object(CriteriaMapper::class)))
    ->addService(FieldCollector::class, singleton(object(FieldCollector::class)))
    ->addService(BaseColumnValidator::class, singleton(object(BaseColumnValidator::class)))
    ->addService(JoinResolver::class, singleton(object(JoinResolver::class)))
    ->addService(SelectCompiler::class, singleton(object(SelectCompiler::class)))
    ->addService(OperatorRegistry::class, singleton(object(OperatorRegistry::class)))
    ->addService(SearchCompiler::class, singleton(object(SearchCompiler::class)))
;

return [
    'aliases' => [],

    'arguments' => [],

    'definitions' => [],

    'runtimeDefinitions' => [],
];
