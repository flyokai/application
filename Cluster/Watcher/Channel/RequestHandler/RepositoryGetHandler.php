<?php

namespace Flyokai\Application\Cluster\Watcher\Channel\RequestHandler;

use Amp\Injector\Meta\ParameterAttribute\ServiceParameter;
use CuyZ\Valinor\Mapper\MappingError;
use Flyokai\Application\Application\RepositoryContainer;
use Flyokai\Application\Cluster\Channel\Request\RepositoryGet;
use Flyokai\Application\Cluster\Channel\Response\RepositoryEntity;
use Flyokai\ApplicationCore\Exception\EntityNotFoundException;
use Flyokai\DataMate\InvalidEntity;
use Flyokai\AmpChannelDispatcher\ErrorResponse;
use Flyokai\AmpChannelDispatcher\Request;
use Flyokai\AmpChannelDispatcher\RequestHandler;
use Flyokai\AmpChannelDispatcher\Response;

class RepositoryGetHandler implements RequestHandler
{
    public function __construct(
        #[ServiceParameter] private RepositoryContainer $repositoryContainer,
    )
    {
    }

    /**
     * @param RepositoryGet $request
     * @return RepositoryEntity|ErrorResponse
     */
    public function handleRequest(Request $request): Response
    {
        try {
            $repository = $this->repositoryContainer->get($request->entityType);
            $entity = $repository->get($request->entityId, ...$request->tweaks);
            return new RepositoryEntity(
                entity: $entity,
                requestId: $request->id()
            );
        } catch (EntityNotFoundException|MappingError|InvalidEntity $exception) {
            return $request->createErrorResponse($exception->getMessage());
        } catch (\Throwable) {
            return $request->createErrorResponse('Unexpected error occurred');
        }
    }
}
