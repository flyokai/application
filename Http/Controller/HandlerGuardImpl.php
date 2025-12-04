<?php

namespace Flyokai\Application\Http\Controller;

use Amp\Http\HttpStatus;
use Amp\Http\Server\Request;
use Amp\Http\Server\Response;
use Amp\Http\Server\RequestHandler;
use Amp\Injector\Meta\ParameterAttribute\ServiceParameter;

class HandlerGuardImpl implements HandlerGuard
{
    public function __construct(
        protected RequestHandler $delegate,
        #[ServiceParameter] protected Authorization $authorization
    ) {
    }

    public function handleRequest(Request $request): Response
    {
        if (!$this->delegate instanceof GuestHandler
            && !$this->authorization->isAllowed($this->delegate, $request)
        ) {
            $ampResponse = new Response(
                status: HttpStatus::UNAUTHORIZED,
                headers: [],
                body: '',
            );
            return $ampResponse;
        }
        return $this->delegate->handleRequest($request);
    }

}
