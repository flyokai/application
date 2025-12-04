<?php

namespace Flyokai\Application\Dto\Acl;

use Flyokai\DataMate\HasAltId;
use Flyokai\DataMate\HasIdDto;
use Flyokai\DataMate\Solid;

class RoleSolid implements HasIdDto, HasAltId, Solid
{
    use RoleTrait;
    use \Flyokai\DataMate\Helper\Solid;
    private string $fragileClassName = Role::class;
    /**
     * @param non-empty-string $name
     * @param Resources $resources
     * @param positive-int|null $role_id
     * @param string $description
     */
    public function __construct(
        public readonly string $name,
        public readonly Resources $resources,
        public readonly int $role_id,
        public readonly string $description,
    )
    {
    }
}
