<?php

namespace Flyokai\Application\Di;

class DefinitionNotExistException extends DiException
{
    public function __construct(
        public readonly string $serviceName,
        string $message = "",
        int $code = 0,
        ?\Throwable $previous = null
    ) {
        parent::__construct($message, $code, $previous);
    }
    public static function fromName(string $serviceName): self
    {
        return new self($serviceName, sprintf('Definition "%s" does not exist', $serviceName));
    }
}
