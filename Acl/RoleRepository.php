<?php

namespace Flyokai\Application\Acl;

use Flyokai\Application\Dto\Acl\Role;
use Flyokai\Application\Dto\Acl\RoleSolid;
use Flyokai\ApplicationCore\Exception\EntityNotFoundException;
use Flyokai\DataMate\HasIdDto;

interface RoleRepository
{
    /**
     * @param Role|RoleSolid|positive-int|non-empty-string|non-empty-string[] $entityId
     * @return list<array{0: string|array, 1: int|string|array}>
     *
     * @throws EntityNotFoundException
     */
    public function getIdCandidates(array|int|string|HasIdDto $entityId, ...$tweaks): array;

    /**
     * @param Role|RoleSolid|positive-int|non-empty-string|non-empty-string[] $entityId
     * @return RoleSolid
     *
     * @throws EntityNotFoundException
     */
    public function get(HasIdDto|int|string|array $entityId, mixed ...$tweaks): RoleSolid;

    /**
     * @param Role|RoleSolid $role
     * @return static
     */
    public function save(HasIdDto $role, mixed ...$tweaks): static;

    /**
     * @param Role|RoleSolid|positive-int|non-empty-string $role
     * @return static
     *
     * @throws EntityNotFoundException
     */
    public function delete(HasIdDto|int|string $role, mixed ...$tweaks): static;
}
