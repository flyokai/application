<?php

namespace Flyokai\Application\Acl;

use CuyZ\Valinor\Mapper\MappingError;

interface RoleManagement
{
    /**
     * @param array<string|int, mixed> $data
     * @return self
     *
     * @throws MappingError
     */
    public function saveInput(array $data): self;
}
