<?php

namespace Flyokai\Application\Cluster\Watcher\Channel;

use Flyokai\AmpChannelDispatcher\Request;
use Flyokai\AmpChannelDispatcher\Response;

class RootRequestHandler extends \Flyokai\Application\Cluster\Channel\RootRequestHandler
{
    public function handleRequest(Request $request): Response
    {
        $response = parent::handleRequest($request);
        $response->setAttribute('worker', $request->getAttribute('worker'));
        return $response;
    }
}
