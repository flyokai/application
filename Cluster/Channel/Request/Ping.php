<?php

namespace Flyokai\Application\Cluster\Channel\Request;

use Flyokai\AmpChannelDispatcher\Request;
use Flyokai\AmpChannelDispatcher\Helper\RequestTrait;

class Ping implements Request
{
    use RequestTrait;

    public function __construct(
        private ?int $id=null,
    )
    {
        $this->id();
    }
}
