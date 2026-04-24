<?php

namespace Flyokai\Application\Cluster\Channel\Response;

use Flyokai\DataMate\HasIdDto;
use Flyokai\AmpChannelDispatcher\Helper\ResponseTrait;
use Flyokai\AmpChannelDispatcher\Response;

class RepositoryEntity implements Response
{
    use ResponseTrait;

    public function __construct(
        public readonly HasIdDto $entity,
        public readonly int      $requestId,
        private ?int             $id=null,
    )
    {
        $this->id();
    }
}
