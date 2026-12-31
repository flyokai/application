<?php

namespace Flyokai\Application\Di;

class PropertyMergeException extends DiException
{
    public function __construct(
        public readonly string $property,
        string $message = "",
        int $code = 0,
        ?\Throwable $previous = null
    ) {
        parent::__construct($message, $code, $previous);
    }

    public static function fromProperty(string $property, ?string $class=null): self
    {
        $key = ($class?$class.'::':'').$property;
        return new self($property, sprintf('Merging property "%s" type mismatch', $key));
    }
}
