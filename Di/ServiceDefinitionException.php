<?php

namespace Flyokai\Application\Di;

use Amp\Injector\Definition;
use Amp\Injector\ServiceDefinition;

class ServiceDefinitionException extends DiException
{
    public function __construct(
        public readonly string $serviceName,
        public readonly Definition $definition,
        string $message = "",
        int $code = 0,
        ?\Throwable $previous = null
    ) {
        parent::__construct($message, $code, $previous);
    }
    public static function fromDefinition(string $serviceName, Definition $definition): self
    {
        return new self(
            $serviceName,
            $definition,
            sprintf('Service "%s" (%s) must implement "%s" interface',
                $serviceName, get_class($definition), ServiceDefinition::class
            ),
        );
    }
}
