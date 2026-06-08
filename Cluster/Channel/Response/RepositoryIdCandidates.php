<?php

namespace Flyokai\Application\Cluster\Channel\Response;

use Flyokai\AmpChannelDispatcher\Helper\ResponseTrait;
use Flyokai\AmpChannelDispatcher\Response;

class RepositoryIdCandidates implements Response
{
    use ResponseTrait;

    public function __construct(
        public readonly array $idCandidates,
        public readonly int   $requestId,
        private ?int          $id = null,
    )
    {
        $this->id();
    }
}
