<?php

namespace Flyokai\Application\Cluster\Channel\Request;

use Wtsergo\AmpChannelDispatcher\Request;
use Wtsergo\AmpChannelDispatcher\Helper\RequestTrait;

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
