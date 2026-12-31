<?php

namespace Flyokai\Application\Cluster\Channel\Request;

use Flyokai\AmpChannelDispatcher\Helper\RequestTrait;
use Flyokai\AmpChannelDispatcher\Request;

class RepositoryBulkSave implements Request
{
    use RequestTrait;

    public function __construct(
        public readonly string $entityType,
        public readonly array  $bulk,
        public readonly array  $tweaks = [],
        private ?int           $id = null,
    )
    {
        $this->id();
    }
}
