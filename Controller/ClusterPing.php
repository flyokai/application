<?php

namespace Flyokai\Application\Controller;

use Amp\Http\HttpStatus;
use Amp\Http\Server\Request;
use Amp\Http\Server\Response;
use Amp\Injector\Meta\ParameterAttribute\ServiceParameter;
use Amp\Serialization\JsonSerializer as SerializerJson;
use Flyokai\Application\Cluster\Worker\Channel\MessageHandler as WorkerMessageHandler;
use Flyokai\Application\Cluster\Channel\Request as ChannelRequest;
use Flyokai\AmpChannelDispatcher\DispatcherException;

class ClusterPing implements \Amp\Http\Server\RequestHandler
{
    public function __construct(
        #[ServiceParameter] private readonly WorkerMessageHandler $messageHandler,
        #[ServiceParameter] private SerializerJson                $jsonSerializer,
    )
    {
    }

    public function handleRequest(Request $request): Response
    {
        try {
            $responseData = $this->messageHandler->getDispatcher()->sendRequest(new ChannelRequest\Ping)->await();
            return new Response(
                status: HttpStatus::OK,
                headers: ['content-type' => 'application/json'],
                body: $this->jsonSerializer->serialize($responseData),
            );
        } catch (\Throwable $exception) {
            if ($exception instanceof DispatcherException) {
                $errorMessage = $exception->getMessage();
            } else {
                $errorMessage = 'Unexpected error';
            }
            return new Response(
                status: HttpStatus::INTERNAL_SERVER_ERROR,
                headers: ['content-type' => 'text/plain'],
                body: $errorMessage,
            );
        }
    }
}
