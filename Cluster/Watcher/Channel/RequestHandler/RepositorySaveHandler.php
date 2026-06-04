<?php

namespace Flyokai\Application\Cluster\Watcher\Channel\RequestHandler;

use Amp\Injector\Meta\ParameterAttribute\ServiceParameter;
use CuyZ\Valinor\Mapper\MappingError;
use Flyokai\Application\Application\RepositoryContainer;
use Flyokai\Application\Cluster\Channel\Request\RepositorySave;
use Flyokai\ApplicationCore\Exception\EntityNotFoundException;
use Flyokai\DataMate\InvalidEntity;
use Flyokai\AmpChannelDispatcher\ErrorResponse;
use Flyokai\AmpChannelDispatcher\Request;
use Flyokai\AmpChannelDispatcher\RequestHandler;
use Flyokai\AmpChannelDispatcher\Response;
use Flyokai\AmpChannelDispatcher\SuccessResponse;

class RepositorySaveHandler implements RequestHandler
{
    public function __construct(
        #[ServiceParameter] private RepositoryContainer $repositoryContainer,
    )
    {
    }

    /**
     * @param RepositorySave $request
     * @return SuccessResponse|ErrorResponse
     */
    public function handleRequest(Request $request): Response
    {
        try {
            $repository = $this->repositoryContainer->get($request->entityType);
            $repository->save($request->entity, ...$request->tweaks);
            return new SuccessResponse(
                requestId: $request->id()
            );
        } catch (EntityNotFoundException|MappingError|InvalidEntity $exception) {
            return $request->createErrorResponse($exception->getMessage());
        } catch (\Throwable $throwable) {
            return $request->createErrorResponse('Unexpected error occurred');
        }
    }
}
