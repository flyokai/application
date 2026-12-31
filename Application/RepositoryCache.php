<?php

namespace Flyokai\Application\Application;

use Amp\Cache\PrefixCache;
use Amp\Injector\Meta\ParameterAttribute\ServiceParameter;

class RepositoryCache implements \Amp\Cache\Cache
{
    private \Amp\Cache\Cache $delegate;
    public function __construct(
        #[ServiceParameter] private Cache $appCache,
        public readonly string $entityType
    )
    {
        $this->delegate = new PrefixCache($this->appCache, $this->entityType);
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
