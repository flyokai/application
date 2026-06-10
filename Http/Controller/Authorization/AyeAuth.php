<?php

namespace Flyokai\Application\Http\Controller\Authorization;

use Amp\Http\Server\Request;
use Amp\Http\Server\RequestHandler;
use Flyokai\Application\Http\Controller\Authorization;

class AyeAuth implements Authorization
{
    public function isAllowed(RequestHandler $requestHandler, Request $request): bool
    {
        return true;
    }

}
