<?php

namespace Flyokai\Application\DB;

use Flyokai\ApplicationCore\DB\ConnectionPool;
use Flyokai\ApplicationCore\DB\InfraConnectionPool;

/**
 * Same as {@see AsyncMysqliConnectionPool} but typed as an {@see InfraConnectionPool}
 * so DI can wire the cluster's `flyok_*` infra repositories at a distinct
 * binding. Configured with {@see InfraConfig} (the cluster's own MySQL),
 * independent of `db.connection.active`.
 */
class InfraAsyncMysqliConnectionPool extends AsyncMysqliConnectionPool implements InfraConnectionPool
{
    public function __construct(InfraConfig $config)
    {
        parent::__construct($config);
    }
}
