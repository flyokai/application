<?php

namespace Flyokai\Application\DB;

use Flyokai\ApplicationCore\DB\ConnectionPool;

use Amp\Cancellation;
use Laminas\Db\Adapter\Adapter;
use Flyokai\Application\DB\TwoLevelConnectionPool\AdapterPool;

class TwoLevelConnectionPool implements ConnectionPool
{
    protected AdapterPool $adapterPool;

    public function __construct(
        protected readonly ConnectionPool $firstPool,
        protected readonly ConnectionPool $secondPool,
        protected int                     $firstLimit = AdapterPool::DEFAULT_FIRST_LEVEL_LIMIT,
        protected int                     $limit = AdapterPool::DEFAULT_POOL_LIMIT,
    )
    {
    }

    public function createConnection(): Adapter
    {
        return $this->adapterPool()->getAdapter();
    }

    protected function adapterPool(): AdapterPool
    {
        if (!isset($this->adapterPool)) {
            $firstPool = $this->firstPool;
            $secondPool = $this->secondPool;
            $firstFactory = static function () use($firstPool) {
                return $firstPool->createConnection();
            };
            $secondFactory = static function () use($secondPool) {
                return $secondPool->createConnection();
            };
            $this->adapterPool = new AdapterPool(
                $firstFactory,
                $secondFactory,
                $this->firstLimit,
                $this->limit
            );
        }
        return $this->adapterPool;
    }

    public function setFirstLimit(int $firstLimit): TwoLevelConnectionPool
    {
        if (isset($this->adapterPool)) {
            throw new \RuntimeException('Cannot change firstLimit: pool already instantiated');
        }
        $this->firstLimit = $firstLimit;
        return $this;
    }
}
