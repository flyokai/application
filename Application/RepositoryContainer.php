<?php

namespace Flyokai\Application\Application;

use Amp\Injector\Composition\Composition;
use Flyokai\ApplicationCore\Exception\EntityNotFoundException;

class RepositoryContainer
{
    public function __construct(
        private readonly Composition $repositories
    )
    {

    }

    public function get(string $entityType): mixed
    {
        return $this->repositories[$entityType]
            ?? throw new EntityNotFoundException(sprintf('Repository "%s" not found', $entityType));
    }
}
