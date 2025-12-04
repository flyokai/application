<?php

namespace Flyokai\Application\Cluster\Channel\Request;

use Flyokai\DataMate\HasIdDto;
use Wtsergo\AmpChannelDispatcher\Helper\RequestTrait;
use Wtsergo\AmpChannelDispatcher\Request;

class RepositorySave implements Request
{
    use RequestTrait;

    public function __construct(
        public readonly string   $entityType,
        public readonly HasIdDto $entity,
        public readonly array    $tweaks=[],
        private ?int             $id=null,
    )
    {
        $this->id();
    }
}
