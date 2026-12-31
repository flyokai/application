<?php

namespace Flyokai\Application\Acl;

use Amp\Cache\Cache as AmpCache;
use Amp\Injector\Meta\ParameterAttribute\ServiceParameter;
use Flyokai\Application\Dto\Acl\RoleSolid;
use Flyokai\Application\Misc\CachedRepositoryTrait;
use Flyokai\DataMate\HasIdDto;

/**
 * @implements CachedRepositoryTrait<RoleSolid>
 */
class RoleRepositoryCached implements RoleRepository
{
    use CachedRepositoryTrait {
        get as traitGet;
    }

    /**
     * @param RoleRepositoryImpl $repository
     * @param AmpCache $cache
     */
    public function __construct(
        #[ServiceParameter] private RoleRepository $repository,
        private AmpCache $cache
    )
    {
    }

    public function get(HasIdDto|int|string|array $entityId, mixed ...$tweaks): RoleSolid
    {
        return $this->traitGet($entityId, ...$tweaks);
    }

}
