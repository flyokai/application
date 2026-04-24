<?php

namespace Flyokai\Application\Cluster\Watcher\Channel\RequestHandler;

use Flyokai\AmpChannelDispatcher\RequestHandler;
use Flyokai\AmpChannelDispatcher\Request;
use Flyokai\AmpChannelDispatcher\Response;
use Flyokai\Application\Cluster\Channel\Response\Pong as PongResponse;

class PingHandler implements RequestHandler
{
    public function handleRequest(Request $request): Response
    {
        return new PongResponse(requestId: $request->id());
    }
}
