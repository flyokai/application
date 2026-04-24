<?php

namespace Flyokai\Application\Cluster\Channel\Response;

use Flyokai\AmpChannelDispatcher\Response;
use Flyokai\AmpChannelDispatcher\Helper\ResponseTrait;

class Pong implements Response
{
    use ResponseTrait;

    public function __construct(
        public readonly int $requestId,
        private ?int $id=null,
    )
    {
        $this->id();
    }
}
