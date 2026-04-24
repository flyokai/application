<?php

namespace Flyokai\Application\DB;

use Laminas\Db\Adapter\Adapter;
use Flyokai\LaminasDbDriverAsync\AsyncMysqli\LinkPool;
use Flyokai\LaminasDbDriverAsync\AsyncMysqli\Driver as MysqliDriver;
use Laminas\Db\Adapter\Platform\Mysql as MysqlPlatform;
use Flyokai\LaminasDbDriverAsync\AsyncMysqli\Connection as AsyncMysqliConnection;
use Flyokai\LaminasDbDriverAsync\AsyncMysqli\ParentConnection as AsyncMysqliParentConnection;

class AsyncMysqliConnectionPool implements ConnectionPool
{
    public const DEFAULT_POOL_LIMIT = 200;
    protected \Closure $linkFactory;
    public function __construct(protected Config $config)
    {
        $this->linkFactory = $this->linkFactory(...);
    }

    public function linkFactory(): AsyncMysqliParentConnection
    {
        $initStatements = $this->config->connectorOptions()['initStatements'] ?? [];
        array_unshift($initStatements, "SET SQL_MODE=''", "SET time_zone = '+00:00'");
        $connection = new AsyncMysqliParentConnection([
            'driver' => 'mysqli',
            'port' => $this->config->mysqlConfig()->getPort(),
            'hostname' => $this->config->mysqlConfig()->getHost(),
            'username' => $this->config->mysqlConfig()->getUser(),
            'password' => $this->config->mysqlConfig()->getPassword(),
            'database' => $this->config->mysqlConfig()->getDatabase(),
            'initStatements' => $initStatements,
        ]);
        $connection->connect();
        return $connection;
    }

    public function createConnection(): Adapter
    {
        static $pool;
        $pool ??= new LinkPool(
            linkFactory: $this->linkFactory,
            limit: $this->config->poolOptions()['max_connections'] ?? DefaultConfig::DEFAULT_POOL_SIZE
        );
        $connection = new AsyncMysqliConnection($pool->getLink());
        $driver = new MysqliDriver($connection);
        $platform = new MysqlPlatform($driver);
        $adapter = new Adapter($driver, $platform);
        return $adapter;
    }

}
