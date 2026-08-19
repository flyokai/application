<?php

namespace Flyokai\Application\Http\Controller;

use Amp\Http\Server\RequestHandler;

interface HandlerGuard extends RequestHandler
{
    public function __construct(
        RequestHandler $delegate,
        Authorization $authorization
    );
}
