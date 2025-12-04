<?php

namespace Flyokai\Application\Cluster\Channel\Response;

use Wtsergo\AmpChannelDispatcher\Response;
use Wtsergo\AmpChannelDispatcher\Helper\ResponseTrait;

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
