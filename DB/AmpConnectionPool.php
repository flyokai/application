<?php

namespace Flyokai\Application\DB;

use Flyokai\ApplicationCore\DB\ConnectionPool;

use Amp\Mysql\MysqlConnectionPool;
use Laminas\Db\Adapter\Adapter;
use Flyokai\LaminasDbDriverAmp\AmpDriver;
use Flyokai\LaminasDbDriverAmp\Connection as AmpConnection;
use Flyokai\LaminasDbDriverAmp\Platform as AmpPlatform;
use function Flyokai\LaminasDbDriverAmp\mysqlConnector;

class AmpConnectionPool implements ConnectionPool
{
    public function __construct(protected Config $config)
    {
    }

    public function createConnection(): Adapter
    {
        static $pool;
        $pool ??= new MysqlConnectionPool(
            config: $this->config->mysqlConfig(),
            maxConnections: $this->config->poolOptions()['max_connections'] ?? DefaultConfig::DEFAULT_POOL_SIZE,
            connector: mysqlConnector(options: $this->config->connectorOptions())
        );
        $connection = new AmpConnection([
            'driver' => 'Pdo_Mysql',
            'connection_pool' => $pool,
            'fiber_mode' => false,
            'port' => $this->config->mysqlConfig()->getPort(),
            'hostname' => $this->config->mysqlConfig()->getHost(),
            'username' => $this->config->mysqlConfig()->getUser(),
            'password' => $this->config->mysqlConfig()->getPassword(),
            'database' => $this->config->mysqlConfig()->getDatabase(),
        ]);
        $driver = new AmpDriver($connection);
        // @phpstan-ignore-next-line
        $platform = new AmpPlatform($driver);
        $adapter = new Adapter($driver, $platform);
        return $adapter;
    }
}
