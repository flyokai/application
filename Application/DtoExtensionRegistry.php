<?php

namespace Flyokai\Application\Application;

use Amp\Injector\Composition\Composition;
use Flyokai\DataMate\DtoExtensionConfig;

/**
 * Registry of DTO extensions, keyed by base Solid/Draft class.
 *
 * Built via DI Composition: each module contributes its DtoExtensionConfig entries.
 */
class DtoExtensionRegistry
{
    /** @var array<class-string, list<DtoExtensionConfig>> keyed by base Solid class */
    private array $bySolid = [];

    /** @var array<class-string, list<DtoExtensionConfig>> keyed by base Draft class */
    private array $byDraft = [];

    public function __construct(Composition $extensions)
    {
        foreach ($extensions as $config) {
            /** @var DtoExtensionConfig $config */
            $this->bySolid[$config->baseSolidClass][] = $config;
            $this->byDraft[$config->baseDraftClass][] = $config;
        }
    }

    /**
     * @param class-string $solidClass
     * @return list<DtoExtensionConfig>
     */
    public function forSolid(string $solidClass): array
    {
        return $this->bySolid[$solidClass] ?? [];
    }

    /**
     * @param class-string $draftClass
     * @return list<DtoExtensionConfig>
     */
    public function forDraft(string $draftClass): array
    {
        return $this->byDraft[$draftClass] ?? [];
    }

    /**
     * @param class-string $dtoClass Solid or Draft class
     * @return list<DtoExtensionConfig>
     */
    public function forDto(string $dtoClass): array
    {
        return $this->bySolid[$dtoClass] ?? $this->byDraft[$dtoClass] ?? [];
    }
}
