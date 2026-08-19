<?php

namespace Flyokai\Application\Controller;

use Amp\Http\HttpStatus;
use Amp\Http\Server\Request;
use Amp\Http\Server\Response;
use Amp\Injector\Meta\ParameterAttribute\ServiceParameter;
use Amp\Serialization\JsonSerializer as SerializerJson;
use function Flyokai\Application\getRealRemoteAddress;

class MyIp implements \Amp\Http\Server\RequestHandler
{
    public function __construct(
        #[ServiceParameter] private SerializerJson $jsonSerializer,
    )
    {
    }

    public function handleRequest(Request $request): Response
    {
        $remoteAddress = explode(':', getRealRemoteAddress($request));
        array_pop($remoteAddress);
        return new Response(
            status: HttpStatus::OK,
            headers: ['content-type' => 'application/json'],
            body: $this->jsonSerializer->serialize(['ip' => implode(':', $remoteAddress)]),
        );
    }
}
