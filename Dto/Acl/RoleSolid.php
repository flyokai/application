<?php

namespace Flyokai\Application\Dto\Acl;

use Flyokai\DataMate\Attribute\Json;
use Flyokai\DataMate\HasAltId;
use Flyokai\DataMate\HasIdDto;
use Flyokai\DataMate\Solid;
use Flyokai\DbSchema\Attribute\Column;
use Flyokai\DbSchema\Attribute\PrimaryKey;
use Flyokai\DbSchema\Attribute\Table;
use Flyokai\DbSchema\Attribute\UniqueKey;

#[Table(name: 'flyok_acl_role')]
#[UniqueKey(name: 'FLYOK_ACL_ROLE__NAME', columns: ['name'])]
class RoleSolid implements HasIdDto, HasAltId, Solid
{
    use RoleTrait;
    use \Flyokai\DataMate\Helper\Solid;
    private string $draftClassName = Role::class;
    /**
     * @param non-empty-string $name
     * @param Resources $resources
     * @param positive-int|null $role_id
     * @param string $description
     */
    public function __construct(
        #[Column(length: 64)]
        public readonly string $name,
        #[Json(target: Resources::class)]
        public readonly Resources $resources,
        #[PrimaryKey(autoIncrement: true)]
        public readonly int $role_id,
        #[Column(length: 255)]
        public readonly string $description,
    )
    {
    }
}
