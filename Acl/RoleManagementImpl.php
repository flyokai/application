<?php

namespace Flyokai\Application\Acl;

use Amp\Injector\Meta\ParameterAttribute\ServiceParameter;
use CuyZ\Valinor\Mapper\MappingError;
use Flyokai\Application\Dto\Acl\Role;

class RoleManagementImpl implements RoleManagement
{
    /**
     * @param RoleRepositoryImpl $repository
     * @param ResourcesNormalizer $normalizer
     */
    public function __construct(
        #[ServiceParameter] private readonly RoleRepository      $repository,
        #[ServiceParameter] private readonly ResourcesNormalizer $normalizer,
    )
    {
    }

    /**
     * @param array<string|int, mixed> $data
     * @return self
     *
     * @throws MappingError
     */
    public function saveInput(array $data): self
    {
        /** @var Role $role */
        $role = Role::fromArgs(...$data);
        $resources = $this->normalizer->normalize($role->resources);
        $role = $role->with(resources: $resources);
        $this->repository->save($role);
        return $this;
    }

}
