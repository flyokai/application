<?php

namespace Flyokai\Application\Di;

use Amp\Injector\AliasResolverImpl;
use Amp\Injector\Composition\CompositionOrdered;
use Amp\Injector\Definition;
use Amp\Injector\Definition\CompositionDefinition;
use Amp\Injector\Definitions;
use Amp\Injector\InjectionException;
use Amp\Injector\ServiceDefinition;
use Amp\Injector\Weaver\RuntimeTypeWeaver;
use CuyZ\Valinor\Mapper\MappingError;
use CuyZ\Valinor\Mapper\TreeMapper;
use CuyZ\Valinor\MapperBuilder;
use Flyokai\Application\Console\AbstractCommand;
use Flyokai\Application\Console\InputDefinition\SymfonyBuilder as InputDefinitionBuilder;
use Flyokai\ApplicationCore\Setup\StepContainer;
use Flyokai\Generic\ExecutionContainer;
use Flyokai\Generic\TunerContainer;
use function Amp\Injector\arguments;
use function Amp\Injector\compositionFactory;
use function Amp\Injector\compositionItem;
use function Amp\Injector\injectableFactory;
use function Amp\Injector\names;
use function Amp\Injector\object;
use function Flyokai\DataMate\getObjectPrivateProperty;

class DiConfig
{
    /**
     * @var array<non-empty-string, ClassArguments>
     */
    protected $arguments = [];

    /**
     * @var array<non-empty-string, mixed>
     */
    protected $definitions = [];

    /**
     * @var array<non-empty-string, mixed>
     */
    protected $runtimeDefinitions = [];

    /**
     * @var array<non-empty-string, class-string>
     */
    protected $aliases = [];

    /**
     * @param mixed[] $diConfigArray
     * @param TreeMapper|null $mapper
     * @return self
     *
     * @throws DiException
     * @throws MappingError
     */
    public static function fromArray(array $diConfigArray, ?TreeMapper $mapper = null): self
    {
        $mapper ??= self::dtoMapper();
        return $mapper->map(
            self::class,
            $diConfigArray
        );
    }

    public static function dtoMapper(): TreeMapper
    {
        static $dtoMapper = null;
        $dtoMapper ??= (new MapperBuilder)
            ->allowPermissiveTypes()
            ->mapper();
        return $dtoMapper;
    }

    /**
     * @throws DiException
     */
    public function merge(DiConfig $diConfig): self
    {
        $clone = clone $this;
        $clone->mergeArguments($diConfig->arguments);
        foreach ($diConfig->arguments as $name => $value) {
            try {
                $clone->arguments[$name] = ($clone->arguments[$name] ?? new ClassArguments())->merge($value);
            } catch (PropertyMergeException $e) {
                throw PropertyMergeException::fromProperty($e->property, $name);
            }
        }
        foreach ($diConfig->definitions as $name => $value) {
            $clone->definitions[$name] = $value;
        }
        foreach ($diConfig->runtimeDefinitions as $name => $value) {
            $clone->runtimeDefinitions[$name] = $value;
        }
        foreach ($diConfig->aliases as $alias => $name) {
            $clone->aliases[$alias] = $name;
        }
        return $clone;
    }

    /**
     * @throws DiException
     */
    private function mergeArguments($arguments): self
    {
        foreach ($arguments as $name => $value) {
            try {
                $this->arguments[$name] = ($this->arguments[$name] ?? new ClassArguments())->merge($value);
            } catch (PropertyMergeException $e) {
                throw PropertyMergeException::fromProperty($e->property, $name);
            }
        }
        return $this;
    }

    /**
     * @return array<non-empty-string, Definition>
     */
    public function definitions(): array
    {
        return $this->definitions;
    }

    /**
     * @return array<non-empty-string, Definition>
     */
    public function runtimeDefinitions(): array
    {
        return $this->runtimeDefinitions;
    }

    /**
     * @return array<non-empty-string, ClassArguments>
     */
    public function arguments(): array
    {
        return $this->arguments;
    }

    /**
     * @return array<non-empty-string, class-string>
     */
    public function aliases(): array
    {
        return $this->aliases;
    }

    /**
     * @param non-empty-string $name
     * @param ServiceDefinition&Definition $definition
     * @return self
     * @throws DefinitionExistException
     */
    public function addService(string $name, ServiceDefinition&Definition $definition): self
    {
        if (isset($this->definitions[$name])) {
            throw DefinitionExistException::fromName($name);
        }
        $this->definitions[$name] = $definition;
        return $this;
    }

    public function getService(string $name): ServiceDefinition&Definition
    {
        if (!isset($this->definitions[$name])) {
            throw DefinitionNotExistException::fromName($name);
        }
        if (!$this->definitions[$name] instanceof ServiceDefinition) {
            throw ServiceDefinitionException::fromDefinition($name, $this->definitions[$name]);
        }
        return $this->definitions[$name];
    }

    /**
     * @param non-empty-string $name
     * @param Definition $definition
     * @return $this
     * @throws DefinitionExistException
     */
    public function addDefinition(string $name, Definition $definition): self
    {
        if (isset($this->definitions[$name])) {
            throw DefinitionExistException::fromName($name);
        }
        $this->definitions[$name] = $definition;
        return $this;
    }

    public function getDefinition(string $name): Definition
    {
        if (!isset($this->definitions[$name])) {
            throw DefinitionNotExistException::fromName($name);
        }
        return $this->definitions[$name];
    }

    /**
     * @param string $namePrefix
     * @param class-string<AbstractCommand> $className
     * @return void
     */
    public function addCommandDefinitions(string $namePrefix, string $className): self
    {
        $this
            ->addDefinition($namePrefix.':execution', object(
                ExecutionContainer::class,
                arguments(names()
                    ->with('items', compositionFactory(CompositionOrdered::selfFactory()))
                )
            ))
            ->addDefinition($namePrefix.':definition:tuner', object(
                TunerContainer::class,
                arguments(names()
                    ->with('items', compositionFactory(CompositionOrdered::selfFactory()))
                )
            ))
            ->addDefinition($namePrefix.':input:tuner', object(
                TunerContainer::class,
                arguments(names()
                    ->with('items', compositionFactory(CompositionOrdered::selfFactory()))
                )
            ))
            ->addDefinition($namePrefix.':definition', object(
                InputDefinitionBuilder::class,
                arguments(names()
                    ->with('tuner', $this->getDefinition($namePrefix.':definition:tuner'))
                )
            ))
            ->addDefinition($namePrefix.'', injectableFactory(
                $className,
                \Closure::fromCallable([$className, 'selfFactory'])->bindTo(null, $className),
                arguments(names()
                    ->with('definitionBuilder', $this->getDefinition($namePrefix.':definition'))
                    ->with('inputTuner', $this->getDefinition($namePrefix.':input:tuner'))
                    ->with('execution', $this->getDefinition($namePrefix.':execution'))
                )
            ))
        ;
        return $this;
    }

    /**
     * @throws DiException
     * @throws InjectionException
     * @throws MappingError
     */
    public function addSetupDbPackageStep(string $packageName): self
    {
        $this
            ->addDefinition("install:db:$packageName", object(
                StepContainer::class,
                arguments(names()
                    ->with('steps', compositionFactory(CompositionOrdered::selfFactory()))
                )
            ))
            ->addDefinition("upgrade:db:$packageName", object(
                StepContainer::class,
                arguments(names()
                    ->with('steps', compositionFactory(CompositionOrdered::selfFactory()))
                )
            ))
        ;
        $diConfig = self::fromArray([
            'arguments' => [
                'install:db' => [
                    'steps' => [
                        "install:db:$packageName" => compositionItem(
                            $this->getDefinition("install:db:$packageName"),
                            package: $packageName
                        ),
                    ]
                ],
                'upgrade:db' => [
                    'steps' => [
                        "upgrade:db:$packageName" => compositionItem(
                            $this->getDefinition("upgrade:db:$packageName"),
                            package: $packageName
                        ),
                    ]
                ]
            ],
        ]);
        $this->mergeArguments($diConfig->arguments);
        return $this;
    }

    public function build(): Di
    {
        $definitions = new Definitions;
        $aliasResolver = new AliasResolverImpl;
        foreach ($this->aliases as $alias => $name) {
            $aliasResolver = $aliasResolver->with($alias, $name);
        }
        foreach ($this->arguments() as $className => $classArguments) {
            if (array_key_exists($className, $this->definitions)) {
                $this->patchDefinitionArguments($this->definitions[$className], $className, $classArguments);
            } else {
                foreach ($classArguments->properties() as $name=>$value) {
                    $paramKey = RuntimeTypeWeaver::parameterKey($className, $name);
                    if ($value instanceof Definition) {
                        $this->runtimeDefinitions[$paramKey] = $value;
                    } else {
                        $this->runtimeDefinitions[$paramKey] = ClassArguments::valueToDefinition($value);
                    }
                }
            }
        }
        foreach ($this->definitions as $name => $definition) {
            $definitions = $definitions->with($definition, $name);
        }
        $runtimeDefinitions = $definitions;
        foreach ($this->runtimeDefinitions as $name => $definition) {
            $runtimeDefinitions = $runtimeDefinitions->with($definition, $name);
        }
        return new Di(
            $definitions,
            $runtimeDefinitions,
            $aliasResolver
        );
    }

    private function patchDefinitionArguments(
        Definition $definition,
        string $className,
        ClassArguments $classArguments
    ): void {
        /** @var \Amp\Injector\Arguments|null $arguments */
        // @phpstan-ignore-next-line
        if (!($arguments = getObjectPrivateProperty($definition, 'arguments'))) {
            if (($definition = getObjectPrivateProperty($definition, 'definition'))) {
                $arguments = getObjectPrivateProperty($definition, 'arguments');
            }
        }
        if (!$arguments) {
            throw new InjectionException(sprintf(
                "Can't patch definition (%s [%s]) arguments",
                $className,
                get_class($definition)
            ));
        }
        $definitions = $arguments->getNames();
        $prependDefinitions = $this->propertiesToDefinitions($classArguments->properties());
        $allNames = array_merge(array_keys($definitions), array_keys($prependDefinitions));
        $prependNames = names();
        foreach ($allNames as $name) {
            $__prepend = $prependDefinitions[$name]??null;
            $__current = $definitions[$name]??null;
            if ($__current && $__prepend) {
                if ($__prepend instanceof CompositionDefinition
                    xor $__current instanceof CompositionDefinition
                ) {
                    throw new InjectionException(sprintf(
                        'Can\'t patch definition (%s [%s]) argument "%s": current type %s merge type %s',
                        $className,
                        get_class($definition),
                        $name,
                        get_class($__current),
                        get_class($__prepend),
                    ));
                }
                if ($__prepend instanceof CompositionDefinition
                    && $__current instanceof CompositionDefinition
                ) {
                    $__prepend = $__current->extendDefinitions($__prepend->getDefinitions());
                }
            }
            if ($__prepend) {
                $prependNames = $prependNames->with($name, $__prepend);
            } elseif ($__current) {
                $prependNames = $prependNames->with($name, $__current);
            }
        }
        $definition->prependArguments(arguments($prependNames));
    }

    /**
     * @param array<non-empty-string, mixed> $properties
     * @param string $namePrefix
     * @return Definition[]
     */
    private function propertiesToDefinitions(array $properties, string $namePrefix=''): array
    {
        $definitions = [];
        foreach ($properties as $name=>$value) {
            if ($value instanceof Definition) {
                $definitions[$namePrefix.$name] = $value;
            } else {
                $definitions[$namePrefix.$name] = ClassArguments::valueToDefinition($value);
            }
        }
        return $definitions;
    }

}
