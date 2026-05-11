<?php

namespace Flyokai\Application\Cluster\Watcher\Channel;

use Flyokai\AmpChannelDispatcher\Request;
use Flyokai\AmpChannelDispatcher\Response;

class RootRequestHandler extends \Flyokai\Application\Cluster\Channel\RootRequestHandler
{
    public function handleRequest(Request $request): Response
    {
        // gc_collect_cycles() runs inside parent::handleRequest()'s finally — no need here.
        $response = parent::handleRequest($request);
        $response->setAttribute('worker', $request->getAttribute('worker'));
        return $response;
    }
}
