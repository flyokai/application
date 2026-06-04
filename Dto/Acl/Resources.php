<?php

namespace Flyokai\Application\Dto\Acl;

class Resources
{
    use \Flyokai\DataMate\Helper\DtoTrait;
    /**
     * @param array<non-negative-int|non-empty-string, non-empty-string|non-empty-string[]|null> $resources
     */
    public function __construct(
        public readonly array $resources,
    )
    {
    }

    public function toArray(): array
    {
        return $this->resources;
    }
}
