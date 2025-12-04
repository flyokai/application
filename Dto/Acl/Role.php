<?php

namespace Flyokai\Application\Dto\Acl;

use Flyokai\DataMate\Fragile;
use Flyokai\DataMate\HasAltId;
use Flyokai\DataMate\HasIdDto;

class Role implements HasIdDto, HasAltId, Fragile
{
    use RoleTrait;
    use \Flyokai\DataMate\Helper\Fragile;
    private string $solidClassName = RoleSolid::class;
    /**
     * @param non-empty-string $name
     * @param Resources $resources
     * @param positive-int|null $role_id
     * @param string $description
     */
    public function __construct(
        public readonly string $name,
        public readonly Resources $resources,
        public readonly ?int $role_id = null,
        public readonly string $description = '',
    )
    {
    }

}
