<?php

namespace Flyokai\Application\Http\Controller;

use Amp\Http\Server\Request;
use Amp\Http\Server\RequestHandler;

interface Authorization
{
    public function isAllowed(RequestHandler $requestHandler, Request $request): bool;
}
