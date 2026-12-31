<?php

namespace Flyokai\Application\Cluster\Repository;

use Flyokai\Application\Cluster\Channel\Request as ChannelRequest;
use Flyokai\Application\Cluster\Channel\Response as ChannelResponse;
use Flyokai\ApplicationCore\Exception\EntityNotFoundException;
use Flyokai\DataMate\HasIdDto;
use Flyokai\AmpChannelDispatcher\DispatcherException;
use Flyokai\AmpChannelDispatcher\ErrorResponse;
use Flyokai\AmpChannelDispatcher\SuccessResponse;

/**
 * @template-covariant TDto
 */
trait RepositoryTrait
{
    /**
     * @return list<array{0: string|array, 1: int|string|array}>
     */
    public function getIdCandidates(array|int|string|HasIdDto $entityId, ...$tweaks): array
    {
        /** @var ChannelResponse\RepositoryIdCandidates|ErrorResponse $response */
        $response = $this->messageHandler->getDispatcher()->sendRequest(
            new ChannelRequest\RepositoryIdCandidates(
                entityType: $this->entityType(),
                entityId: $entityId,
                tweaks: $tweaks
            )
        )->await();
        if ($response instanceof ErrorResponse) {
            throw new EntityNotFoundException($response->message);
        }
        if (!$response instanceof ChannelResponse\RepositoryIdCandidates) {
            throw new DispatcherException('Unexpected error occurred');
        }
        return $response->idCandidates;
    }
    /**
     * @return TDto
     */
    public function get(array|int|string|HasIdDto $entityId, ...$tweaks): HasIdDto
    {
        /** @var ChannelResponse\RepositoryEntity|ErrorResponse $response */
        $response = $this->messageHandler->getDispatcher()->sendRequest(
            new ChannelRequest\RepositoryGet(
                entityType: $this->entityType(),
                entityId: $entityId,
                tweaks: $tweaks
            )
        )->await();
        if ($response instanceof ErrorResponse) {
            throw new EntityNotFoundException($response->message);
        }
        if (!$response instanceof ChannelResponse\RepositoryEntity) {
            throw new DispatcherException('Unexpected error occurred');
        }
        return $response->entity;
    }

    public function save(HasIdDto $dto, ...$tweaks): static
    {
        /** @var SuccessResponse|ErrorResponse $response */
        $response = $this->messageHandler->getDispatcher()->sendRequest(
            new ChannelRequest\RepositorySave(
                entityType: $this->entityType(),
                entity: $dto,
                tweaks: $tweaks
            )
        )->await();
        if ($response instanceof ErrorResponse) {
            throw new DispatcherException($response->message);
        }
        if (!$response instanceof SuccessResponse) {
            throw new DispatcherException('Unexpected error occurred');
        }
        return $this;
    }

    public function bulkSave(array $dtoBulk, ...$tweaks): static
    {
        /** @var SuccessResponse|ErrorResponse $response */
        $response = $this->messageHandler->getDispatcher()->sendRequest(
            new ChannelRequest\RepositoryBulkSave(
                entityType: $this->entityType(),
                bulk: $dtoBulk,
                tweaks: $tweaks
            )
        )->await();
        if ($response instanceof ErrorResponse) {
            throw new DispatcherException($response->message);
        }
        if (!$response instanceof SuccessResponse) {
            throw new DispatcherException('Unexpected error occurred');
        }
        return $this;
    }

    public function delete(int|string|HasIdDto $dto, ...$tweaks): static
    {
        /** @var SuccessResponse|ErrorResponse $response */
        $response = $this->messageHandler->getDispatcher()->sendRequest(
            new ChannelRequest\RepositorySave(
                entityType: $this->entityType(),
                entity: $dto,
                tweaks: $tweaks
            )
        )->await();
        if ($response instanceof ErrorResponse) {
            throw new DispatcherException($response->message);
        }
        if (!$response instanceof SuccessResponse) {
            throw new DispatcherException('Unexpected error occurred');
        }
        return $this;
    }
}
