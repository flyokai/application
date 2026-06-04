<?php

namespace Flyokai\Application\Bootstrap;

use Amp\Injector\AliasResolverImpl;
use Amp\Injector\Application;
use Amp\Injector\Container;
use Amp\Injector\InjectionException;
use Amp\Injector\Injector;
use Amp\Injector\WeakRefContainer;
use Amp\Injector\Weaver;
use CuyZ\Valinor\Mapper\MappingError;
use CuyZ\Valinor\Mapper\TreeMapper;
use CuyZ\Valinor\MapperBuilder;
use Laminas\Config\Config as LaminasConfig;
use Flyokai\Application\Di\DiConfig as DiConfig;
use Flyokai\ApplicationCore\Application\Config as AppConfig;
use Flyokai\ApplicationCore\Application\Config\ConfigPile;
use Flyokai\Application\Di\DiException;
use Flyokai\Application\Di\DefinitionExistException;
use Flyokai\ApplicationCore\Http\WebRouteRegistry;
use function Amp\Injector\object;
use function Amp\Injector\any;
use function Amp\Injector\names;
use function Amp\Injector\runtimeTypes;
use Flyokai\ApplicationCore\Application\ApplicationType;
use function Amp\Injector\singleton;
use function Amp\Injector\types;
use function Amp\Injector\value;
use function Flyokai\DataMate\isClassName;

class RootBootstrap implements Bootstrap
{
    /**
     * @var array<non-empty-string, Weaver>
     */
    protected array $extraWeavers = [];

    /**
     * @param ApplicationType $applicationType
     * @param string $name
     * @param array<string, class-string<ModuleBootstrap>> $modules
     * @param Flag[] $flags
     * @param array<string, mixed> $options
     * @param MapperBuilder $mapperBuilder
     * @param DiConfig $diConfig
     * @param AppConfig $appConfig
     * @throws BootstrapException
     */
    public function __construct(
        public readonly ApplicationType $applicationType,
        public readonly string $name,
        protected array $modules,
        protected array $flags = [],
        protected array $options = [],
        protected MapperBuilder $mapperBuilder = new MapperBuilder,
        protected DiConfig $diConfig = new DiConfig(),
        protected AppConfig $appConfig = new ConfigPile()
    ) {
        foreach ($this->flags as $flag) {
            if (!$flag instanceof Flag) {
                throw new BootstrapException('Flags elements should be an instance of ' . Flag::class);
            }
        }
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getApplicationType(): ApplicationType
    {
        return $this->applicationType;
    }

    public function hasFlag(Flag $flag): bool
    {
        return in_array($flag, $this->flags, true);
    }

    public function addDiConfigFile($filename, ?ModuleBootstrap $moduleBootstrap=null): self
    {
        $rootBootstrap = $this;
        $diConfigArray = require $filename;
        return $this->addDiConfigArray($diConfigArray);
    }

    public function addDiConfigArray(array $diConfigArray, ?ModuleBootstrap $moduleBootstrap=null): self
    {
        return $this->addDiConfig(
            $this->dtoMapper()->map(DiConfig::class, $diConfigArray)
        );
    }

    public function addDiConfig(DiConfig $diConfig, ?ModuleBootstrap $moduleBootstrap=null): self
    {
        $this->diConfig = $this->diConfig->merge($diConfig);
        return $this;
    }

    public function getDiConfig(): DiConfig
    {
        return $this->diConfig;
    }

    protected ?TreeMapper $dtoMapper = null;
    public function dtoMapper(): TreeMapper
    {
        if (null === $this->dtoMapper) {
            $this->dtoMapper = $this->mapperBuilder
                ->allowPermissiveTypes()
                ->mapper();
        }
        return $this->dtoMapper;
    }

    /**
     * @param Weaver $weaver
     * @param non-empty-string $name
     * @return $this
     */
    public function addDiWeaver(Weaver $weaver, string $name): self
    {
        $this->extraWeavers[$name] = $weaver;
        return $this;
    }

    public function addAppConfig(LaminasConfig $config): self
    {
        $this->appConfig->mergeDefault($config);
        return $this;
    }

    public function addAppLocalConfig(LaminasConfig $config, bool $initial = false): self
    {
        $this->appConfig->mergeLocal($config, $initial);
        return $this;
    }

    protected ?string $currentPackage=null;
    public function currentPackage(): ?string
    {
        return $this->currentPackage;
    }

    /**
     * @return Application
     *
     * @throws DiException
     * @throws InjectionException
     * @throws MappingError
     * @throws \ReflectionException
     */
    public function bootstrapApplication(): Application
    {
        if (defined('FLYOK_CONFIG_FILE')) {
            $this->appConfig->mergeLocal(
                // @phpstan-ignore-next-line
                \Laminas\Config\Factory::fromFile(FLYOK_CONFIG_FILE, true),
                true
            );
        }
        foreach ($this->getModules() as $packageName => $module) {
            $this->currentPackage = $packageName;
            $module->init($this);
            $this->currentPackage = null;
        }

        $di = $this->getDiConfig()->build();
        /** @var AliasResolverImpl $aliasResolver */
        $aliasResolver = $di->aliasResolver;
        $definitions = $di->definitions;
        $runtimeDefinitions = $di->runtimeDefinitions;

        $aliasResolver = $aliasResolver->with(Container::class, WeakRefContainer::class);
        $wrContainer = new WeakRefContainer();
        $wrContainerDef = singleton(value($wrContainer));
        $definitions = $definitions->with($wrContainerDef, WeakRefContainer::class);
        $runtimeDefinitions = $runtimeDefinitions->with($wrContainerDef, WeakRefContainer::class);

        $appConfigDef = singleton(value($this->appConfig));
        $definitions = $definitions->with($appConfigDef, AppConfig::class);
        $runtimeDefinitions = $runtimeDefinitions->with($appConfigDef, AppConfig::class);

        $nameWeaver = names();
        $typeWeaver = types();
        $runtimeTypes = runtimeTypes($runtimeDefinitions, $aliasResolver);
        //$automaticTypes = automaticTypes($definitions, $aliasResolver);
        foreach ($definitions as $id => $definition) {
            if (isClassName($id)) {
                /** @var class-string $id */
                $typeWeaver = $typeWeaver->with($id, $definition);
            } else {
                $nameWeaver = $nameWeaver->with($id, $definition);
            }
        }

        $diInjector = (new Injector(any(
            $nameWeaver,
            $typeWeaver,
            //$automaticTypes,
            $runtimeTypes,
            ...$this->extraWeavers
        )))->withAlias($aliasResolver->alias(...));

        $application = new Application(
            $diInjector,
            $definitions,
            $this->applicationType->buildName($this->name),
            $aliasResolver
        );

        $wrContainer->setSubject($application->getContainer());

        foreach ($this->getModules() as $packageName => $module) {
            $this->currentPackage = $packageName;
            $module->bootstrap($application);
            $this->currentPackage = null;
        }

        return $application;
    }

    /**
     * @var array<string, ModuleBootstrap>
     */
    protected array $loadedModules = [];
    protected bool $modulesLoaded = false;
    public function loadModules(): self
    {
        if (!$this->modulesLoaded) {
            foreach ($this->modules as $packageName => $bsClass) {
                $this->loadedModules[$packageName] = new $bsClass;
            }
            $this->modulesLoaded = true;
        }
        return $this;
    }

    /**
     * @return array<string, ModuleBootstrap>
     */
    public function getModules(): array
    {
        $this->loadModules();
        return $this->loadedModules;
    }

    protected ?WebRouteRegistry $webRouteRegistry = null;

    public function getWebRouteRegistry(): WebRouteRegistry
    {
        if ($this->webRouteRegistry === null) {
            $this->webRouteRegistry = new WebRouteRegistry();
            $this->diConfig->addService(
                'webRouteRegistry:default',
                singleton(value($this->webRouteRegistry))
            );
        }
        return $this->webRouteRegistry;
    }

    public function addWebRoutes(iterable $routes): self
    {
        $registry = $this->getWebRouteRegistry();
        foreach ($routes as $route) {
            [$method, $uri, $controllerClass] = $route;
            $registry->addRoute($method, $uri, $controllerClass);
            try {
                $this->diConfig->addDefinition(
                    $controllerClass,
                    singleton(object($controllerClass))
                );
            } catch (DefinitionExistException) {
            }
        }
        return $this;
    }

}
