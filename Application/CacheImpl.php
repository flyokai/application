<?php

namespace Flyokai\Application\Application;

use Amp\Cache\AtomicCache;
use Amp\Cache\CacheException;
use Amp\Cache\LocalCache;
use Amp\Sync\KeyedMutex;
use Amp\Sync\LocalKeyedMutex;

class CacheImpl implements Cache
{
    private AtomicCache $delegate;

    public function __construct(
        int $sizeLimit = 10000,
        float $gcInterval = 60,
        KeyedMutex $mutex = new LocalKeyedMutex()
    )
    {
        $this->delegate = new AtomicCache(
            new LocalCache($sizeLimit, $gcInterval),
            $mutex
        );
    }

    public function get(string $key): mixed
    {
        return $this->delegate->get($key);
    }

    public function set(string $key, mixed $value, ?int $ttl = null): void
    {
        $this->delegate->set($key, $value, $ttl);
    }

    public function delete(string $key): ?bool
    {
        return $this->delegate->delete($key);
    }

}
