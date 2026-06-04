<?php

namespace Flyokai\Application\DB;

use Flyokai\ApplicationCore\DB\ConnectionPool;

use Laminas\Db\Adapter\Adapter;
use Flyokai\LaminasDbDriverAsync\AsyncPdo\Connection as AsyncPdoConnection;
use Flyokai\LaminasDbDriverAsync\AsyncPdo\Driver as AsyncPdoDriver;
use Flyokai\LaminasDbDriverAsync\AsyncPdo\PdoWorkerPool as AsyncPdoWorkerPool;
use Flyokai\LaminasDbDriverAsync\AsyncPdo\Platform as AsyncPdoPlatform;

class AsyncPdoConnectionPool implements ConnectionPool
{
    public function __construct(protected Config $config)
    {
    }

    public function createConnection(): Adapter
    {
        static $pool;
        $pool ??= new AsyncPdoWorkerPool(
            workerLimit: $this->config->poolOptions()['worker_limit'] ?? AsyncPdoWorkerPool::DEFAULT_WORKER_LIMIT
        );
        $connectorOptions = $this->config->connectorOptions();
        $connectorOptions['initStatements'] ??= [];
        $connectorOptions['initStatements'][] = "SET SQL_MODE=''";
        $connectorOptions['initStatements'][] = "SET time_zone = '+00:00'";
        $connection = new AsyncPdoConnection([
            'driver' => 'Pdo_Mysql',
            'worker_pool' => $pool,
            'fiber_mode' => false,
            'port' => $this->config->mysqlConfig()->getPort(),
            'hostname' => $this->config->mysqlConfig()->getHost(),
            'username' => $this->config->mysqlConfig()->getUser(),
            'password' => $this->config->mysqlConfig()->getPassword(),
            'database' => $this->config->mysqlConfig()->getDatabase(),
            'connectorOptions' => $connectorOptions
        ]);
        $connection->setPool($pool);
        $driver = new AsyncPdoDriver($connection);
        $platform = new AsyncPdoPlatform($driver);
        $adapter = new Adapter($driver, $platform);
        return $adapter;
    }
}
