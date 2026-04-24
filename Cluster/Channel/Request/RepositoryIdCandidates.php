<?php

namespace Flyokai\Application\Cluster\Channel\Request;

use Flyokai\DataMate\HasIdDto;
use Flyokai\AmpChannelDispatcher\Helper\RequestTrait;
use Flyokai\AmpChannelDispatcher\Request;

class RepositoryIdCandidates implements Request
{
    use RequestTrait;

    public function __construct(
        public readonly string $entityType,
        public readonly array|int|string|HasIdDto $entityId,
        public readonly array $tweaks=[],
        private ?int $id=null,
    )
    {
        $this->id();
    }
}
