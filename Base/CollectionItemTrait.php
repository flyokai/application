<?php

namespace Flyokai\Application\Base;

use Amp\Injector\Meta\Type;

trait CollectionItemTrait
{
    public static function objectFromArray(array $array): static
    {
        $undefined = [];
        $resolvedArray = [];
        foreach (self::parameters(static::class) as $parameter) {
            if ($class = Type::fromReflection($parameter->getType())->getTypes()) {
                if (is_array($class) && method_exists(reset($class), 'fromArray')) {
                    $className = reset($class);
                    $classParamResolved = call_user_func([$className, 'fromArray'], $array);
                    $processedParams = self::parameters($className);
                    $processedParamNames = [];
                    foreach ($processedParams as $processedParam) {
                        $processedParamNames[$processedParam->getName()] = true;
                    }
                    foreach ($array as $paramName => $value) {
                        if (!array_key_exists($paramName,$processedParamNames)) {
                            $resolvedArray['additional_data'][$paramName] = $value;
                            $array['additional_data'][$paramName] = $value;
                        }
                    }
                    $resolvedArray[$parameter->getName()] =$classParamResolved;
                }
            }
            if (!array_key_exists($parameter->getName(), $array)
                && $parameter->allowsNull()
            ) {
                $undefined[] = $parameter->getName();
            }
        };
        $dto = static::dtoMapper()->map(
            static::class,
            $resolvedArray
        );
        $dto->undefined = array_flip($undefined);
        return $dto;
    }
}
