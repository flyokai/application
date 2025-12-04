<?php

namespace Flyokai\Application\Cluster\Channel\Request;

use Wtsergo\AmpChannelDispatcher\Helper\RequestTrait;
use Wtsergo\AmpChannelDispatcher\Request;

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
