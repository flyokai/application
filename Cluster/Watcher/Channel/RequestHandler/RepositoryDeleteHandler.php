<?php

namespace Flyokai\Application\Cluster\Watcher\Channel\RequestHandler;

use Amp\Injector\Meta\ParameterAttribute\ServiceParameter;
use CuyZ\Valinor\Mapper\MappingError;
use Flyokai\Application\Application\RepositoryContainer;
use Flyokai\Application\Cluster\Channel\Request\RepositoryDelete;
use Flyokai\Application\Exception\EntityNotFoundException;
use Flyokai\DataMate\InvalidEntity;
use Wtsergo\AmpChannelDispatcher\ErrorResponse;
use Wtsergo\AmpChannelDispatcher\Request;
use Wtsergo\AmpChannelDispatcher\RequestHandler;
use Wtsergo\AmpChannelDispatcher\Response;
use Wtsergo\AmpChannelDispatcher\SuccessResponse;

class RepositoryDeleteHandler implements RequestHandler
{
    public function __construct(
        #[ServiceParameter] private RepositoryContainer $repositoryContainer,
    )
    {
    }

    /**
     * @param RepositoryDelete $request
     * @return SuccessResponse|ErrorResponse
     */
    public function handleRequest(Request $request): Response
    {
        try {
            $repository = $this->repositoryContainer->get($request->entityType);
            $repository->delete($request->entity, ...$request->tweaks);
            return new SuccessResponse(
                requestId: $request->id()
            );
        } catch (EntityNotFoundException|MappingError|InvalidEntity $exception) {
            return $request->createErrorResponse($exception->getMessage());
        } catch (\Throwable) {
            return $request->createErrorResponse('Unexpected error occurred');
        }
    }
}
