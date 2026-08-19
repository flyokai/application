<?php

namespace Flyokai\Application\Acl;

use Amp\Injector\Meta\ParameterAttribute\ServiceParameter;
use CuyZ\Valinor\MapperBuilder;
use Flyokai\ApplicationCore\Base\AbstractRepository;
use Flyokai\ApplicationCore\DB\InfraConnectionPool;
use Flyokai\Application\Dto\Acl\Role;
use Flyokai\Application\Dto\Acl\RoleSolid;
use Flyokai\Application\Setup\TableName;
use Flyokai\DataMate\HasIdDto;

class RoleRepositoryImpl extends AbstractRepository implements RoleRepository
{
    public function __construct(
        #[ServiceParameter] private AclProvider $aclProvider,
        #[ServiceParameter] InfraConnectionPool $connectionPool,
        MapperBuilder $mapperBuilder = new MapperBuilder
    ) {
        parent::__construct($connectionPool, $mapperBuilder);
    }

    public function tableName(): string
    {
        return TableName::ACL_ROLE->value;
    }

    public function entityType(): string
    {
        return Role::entityType();
    }

    public function dtoClassName(bool $solid=false): string
    {
        return $solid ? RoleSolid::class : Role::class;
    }

    public function get(HasIdDto|int|string|array $entityId, mixed ...$tweaks): RoleSolid
    {
        $role = parent::get($entityId);
        $acl = $this->aclProvider->get();
        if (!$acl->hasRole($role->name)) {
            $acl->addRole($role->name);
            if (empty($role->resources->toArray())) {
                $acl->allow($role->name);
            } else {
                foreach ($role->resources->resources as $resource=>$_) {
                    $acl->allow($role->name, $resource);
                }
            }
        }
        return $role;
    }

}
