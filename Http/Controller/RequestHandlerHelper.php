<?php

namespace Flyokai\Application\Http\Controller;

use Amp\Http\HttpStatus;
use Amp\Http\Server\Request;
use Amp\Http\Server\Response;
use CuyZ\Valinor\Mapper\MappingError;
use function Flyokai\DataMate\extractDtoMappingErrors;

trait RequestHandlerHelper
{
    public function handleRequest(Request $request): Response
    {
        try {
            return $this->_handleRequest($request);
        } catch (\Throwable $exception) {
            if ($exception instanceof MappingError) {
                extractDtoMappingErrors($exception, 0, $this->logger);
            }
            $this->logger?->error("$exception");
            return new Response(
                status: HttpStatus::INTERNAL_SERVER_ERROR,
                headers: ['content-type' => 'application/json'],
                body: $this->jsonSerializer?->serialize(['status' => "error", 'error' => 'Unexpected error'])??''
            );
        }
    }
}
