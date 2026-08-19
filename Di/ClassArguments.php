<?php

namespace Flyokai\Application\Di;

use Amp\Injector\Composition\Composition;
use Amp\Injector\Composition\CompositionImpl;
use Amp\Injector\Definition;
use Amp\Injector\Definition\CompositionDefinition;
use Amp\Injector\Definitions;
use function Amp\Injector\compositionFactory;
use function Amp\Injector\value;

class ClassArguments
{
    /**
     * @var array<non-empty-string, mixed>
     */
    protected $properties = [];

    public function merge(ClassArguments $arguments): self
    {
        $clone = clone $this;
        foreach ($arguments->properties() as $property => $value) {
            $current = $clone->properties[$property]??null;
            if (is_array($value)) {
                if (self::isCompositionArray($value)
                    || $current instanceof CompositionDefinition
                ) {
                    $clone->properties[$property] ??= compositionFactory(
                        CompositionImpl::selfFactory(),
                        (new Definitions)
                    );
                    $clone->properties[$property]->extendDefinitions(
                        self::arrayToDefinitions($value)
                    );
                } elseif (array_key_exists($property, $clone->properties)
                    && !is_array($clone->properties[$property])
                ) {
                    throw PropertyMergeException::fromProperty($property);
                } else {
                    $clone->properties[$property] = array_replace_recursive(
                        ($clone->properties[$property]??[]),
                        $value
                    );
                }
            } elseif ($value instanceof CompositionDefinition) {
                $current ??= compositionFactory(
                    CompositionImpl::selfFactory(),
                    (new Definitions)
                );
                if (is_array($current)) {
                    $current = self::arrayToDefinitions($current);
                }
                if (!$current instanceof CompositionDefinition) {
                    throw PropertyMergeException::fromProperty($property);
                }
                $value->extendDefinitions($current->getDefinitions());
                $clone->properties[$property] = $value;
            } else {
                if (is_array($current) || $current instanceof CompositionDefinition) {
                    throw PropertyMergeException::fromProperty($property);
                }
                $clone->properties[$property] = $value;
            }
        }
        return $clone;
    }

    /**
     * @return array<non-empty-string, mixed>
     */
    public function properties(): array
    {
        return $this->properties;
    }

    /**
     * @param mixed[] $value
     * @return bool
     */
    public static function isCompositionArray(array $value): bool
    {
        $isComposition = false;
        foreach ($value as $subValue) {
            if (($isComposition = $subValue instanceof Definition)) {
                break;
            }
        }
        return $isComposition;
    }

    /**
     * @param array<non-empty-string, mixed> $array
     * @return Definitions
     */
    public static function arrayToDefinitions(array $array): Definitions
    {
        $definitions = (new Definitions);
        foreach ($array as $subKey=>$subValue) {
            if ($subValue instanceof Definition) {
                $definitions = $definitions->with($subValue, $subKey);
            } else {
                $definitions = $definitions->with(value($subValue), $subKey);
            }
        }
        return $definitions;
    }

    public static function valueToDefinition(mixed $value): Definition
    {
        if (is_array($value)) {
            if (self::isCompositionArray($value)) {
                $valueDefinition = compositionFactory(
                    CompositionImpl::selfFactory(),
                    self::arrayToDefinitions($value)
                );
            } else {
                $valueDefinition = value($value);
            }
        } elseif ($value instanceof Definition) {
            $valueDefinition = $value;
        } else {
            $valueDefinition = value($value);
        }
        return $valueDefinition;
    }
}
