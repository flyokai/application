<?php

namespace Flyokai\Application\Misc;

use Flyokai\DataMate\HasIdDto;

/**
 * @template-covariant TDto
 */
trait CachedRepositoryTrait
{
    private ?int $cacheTtl = null;
    /**
     * @return list<array{0: string|array, 1: int|string|array}>
     */
    public function getIdCandidates(array|int|string|HasIdDto $entityId, ...$tweaks): array
    {
        return $this->repository->getIdCandidates($entityId, ...$tweaks);
    }

    /**
     * @return TDto
     */
    public function get(array|int|string|HasIdDto $entityId, ...$tweaks): HasIdDto
    {
        $dto = $this->findCacheEntry($entityId, ...$tweaks);
        if (!$dto) {
            $dto = $this->repository->get($entityId, ...$tweaks);
            if ($dto->id()) {
                $this->saveCacheEntries($dto);
            }
        }
        return $dto;
    }

    public function save(HasIdDto $dto, ...$tweaks): static
    {
        $this->deleteCacheEntries($dto, ...$tweaks);
        $this->repository->save($dto, ...$tweaks);
        return $this;
    }

    public function delete(int|string|HasIdDto $dto, ...$tweaks): static
    {
        if (!$dto instanceof HasIdDto) {
            $dto = $this->get($dto, ...$tweaks);
        }
        if ($dto->id()) {
            $this->deleteCacheEntries($dto, ...$tweaks);
        }
        $this->repository->delete($dto, ...$tweaks);
        return $this;
    }

    /**
     * @return TDto|null
     */
    private function findCacheEntry(array|int|string|HasIdDto $entityId, ...$tweaks): ?HasIdDto
    {
        $idCandidates = $this->repository->getIdCandidates($entityId, ...$tweaks);
        $found = null;
        foreach ($idCandidates as $candidate) {
            if (($_ = $this->cache->get(serialize($candidate)))) {
                $found = $_;
                break;
            }
        }
        return $found;
    }

    private function saveCacheEntries(HasIdDto $dto): static
    {
        $idCandidates = $this->repository->getIdCandidates($dto);
        foreach ($idCandidates as $candidate) {
            $this->cache->set(serialize($candidate), $dto, $this->cacheTtl);
        }
        return $this;
    }

    private function deleteCacheEntries(array|int|string|HasIdDto $entityId, ...$tweaks): static
    {
        $idCandidates = $this->repository->getIdCandidates($entityId, ...$tweaks);
        foreach ($idCandidates as $candidate) {
            $this->cache->delete(serialize($candidate));
        }
        return $this;
    }
}
