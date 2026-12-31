<?php

namespace Flyokai\Application\Cluster\Repository;

use Amp\Injector\Meta\ParameterAttribute\ServiceParameter;
use Flyokai\Application\Acl\AclProvider;
use Flyokai\Application\Cluster\Worker\Channel\MessageHandler as WorkerMessageHandler;
use Flyokai\Application\Dto\Acl\Role;
use Flyokai\Application\Dto\Acl\RoleSolid;
use Flyokai\DataMate\HasIdDto;

class AclRoleRepository implements \Flyokai\Application\Acl\RoleRepository
{
    use RepositoryTrait {
        get as traitGet;
    }

    public function __construct(
        #[ServiceParameter] private WorkerMessageHandler $messageHandler,
        #[ServiceParameter] private AclProvider $aclProvider,
    )
    {
    }

    public function entityType(): string
    {
        return Role::entityType();
    }

    public function get(HasIdDto|int|string|array $entityId, mixed ...$tweaks): RoleSolid
    {
        $role = $this->traitGet($entityId, ...$tweaks);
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
