<?php

namespace Flyokai\Application\Cluster\Watcher\Channel\RequestHandler;

use Wtsergo\AmpChannelDispatcher\RequestHandler;
use Wtsergo\AmpChannelDispatcher\Request;
use Wtsergo\AmpChannelDispatcher\Response;
use Flyokai\Application\Cluster\Channel\Response\Pong as PongResponse;

class PingHandler implements RequestHandler
{
    public function handleRequest(Request $request): Response
    {
        return new PongResponse(requestId: $request->id());
    }
}
