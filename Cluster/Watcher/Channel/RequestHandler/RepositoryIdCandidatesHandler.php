<?php

namespace Flyokai\Application\Cluster\Watcher\Channel\RequestHandler;

use Amp\Injector\Meta\ParameterAttribute\ServiceParameter;
use CuyZ\Valinor\Mapper\MappingError;
use Flyokai\Application\Application\RepositoryContainer;
use Flyokai\Application\Cluster\Channel\Request\RepositoryIdCandidates;
use Flyokai\Application\Cluster\Channel\Response\RepositoryIdCandidates as IdCandidatesResponse;
use Flyokai\ApplicationCore\Exception\EntityNotFoundException;
use Flyokai\DataMate\InvalidEntity;
use Flyokai\AmpChannelDispatcher\ErrorResponse;
use Flyokai\AmpChannelDispatcher\Request;
use Flyokai\AmpChannelDispatcher\RequestHandler;
use Flyokai\AmpChannelDispatcher\Response;

class RepositoryIdCandidatesHandler implements RequestHandler
{
    public function __construct(
        #[ServiceParameter] private RepositoryContainer $repositoryContainer,
    )
    {
    }

    /**
     * @param RepositoryIdCandidates $request
     * @return IdCandidatesResponse|ErrorResponse
     */
    public function handleRequest(Request $request): Response
    {
        try {
            $repository = $this->repositoryContainer->get($request->entityType);
            $idCandidates = $repository->getIdCandidates($request->entityId, ...$request->tweaks);
            return new IdCandidatesResponse(
                idCandidates: $idCandidates,
                requestId: $request->id()
            );
        } catch (EntityNotFoundException|MappingError|InvalidEntity $exception) {
            return $request->createErrorResponse($exception->getMessage());
        } catch (\Throwable) {
            return $request->createErrorResponse('Unexpected error occurred');
        }
    }
}
