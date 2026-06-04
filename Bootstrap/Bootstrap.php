<?php

namespace Flyokai\Application\Bootstrap;

use CuyZ\Valinor\Mapper\MappingError;
use Flyokai\ApplicationCore\Application\ApplicationType;
use Flyokai\Application\Di\DiConfig as DiConfig;
use Flyokai\ApplicationCore\Http\WebRouteRegistry;
use Laminas\Config\Config as LaminasConfig;
use Flyokai\Application\Di\DiException;

interface Bootstrap
{
    /**
     * @return string
     */
    public function getName(): string;

    /**
     * @return ApplicationType
     */
    public function getApplicationType(): ApplicationType;

    /**
     * @param string $filename
     * @param ModuleBootstrap|null $moduleBootstrap
     * @return self
     *
     * @throws DiException
     * @throws MappingError
     */
    public function addDiConfigFile(string $filename, ?ModuleBootstrap $moduleBootstrap=null): self;

    /**
     * @param mixed[] $diConfigArray
     * @param ModuleBootstrap|null $moduleBootstrap
     * @return self
     *
     * @throws DiException
     * @throws MappingError
     */
    public function addDiConfigArray(array $diConfigArray, ?ModuleBootstrap $moduleBootstrap=null): self;

    /**
     * @param DiConfig $diConfig
     * @param ModuleBootstrap|null $moduleBootstrap
     * @return self
     *
     * @throws DiException
     */
    public function addDiConfig(DiConfig $diConfig, ?ModuleBootstrap $moduleBootstrap=null): self;

    /**
     * @return DiConfig
     */
    public function getDiConfig(): DiConfig;

    /**
     * @param LaminasConfig $config
     * @return self
     */
    public function addAppConfig(LaminasConfig $config): self;

    /**
     * @param LaminasConfig $config
     * @return self
     */
    public function addAppLocalConfig(LaminasConfig $config, bool $initial = false): self;

    /**
     * @return array<non-empty-string, ModuleBootstrap>
     */
    public function getModules(): array;

    /**
     * Register web routes and auto-register their controller classes as DI definitions.
     *
     * @param iterable<array{0: string|string[], 1: string, 2: class-string}> $routes
     * @return self
     *
     * @throws DiException
     */
    public function addWebRoutes(iterable $routes): self;

    public function getWebRouteRegistry(): WebRouteRegistry;
}
