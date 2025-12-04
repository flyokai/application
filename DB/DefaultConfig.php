<?php

namespace Flyokai\Application\DB;

use Amp\Mysql\MysqlConfig;
use Flyokai\Application\Application\Config as AppConfig;
use Flyokai\Application\Application\Config\ConfigPile as AppConfigImpl;
use Wtsergo\LaminasDbDriverAmp\Connection as AmpConnection;
use Wtsergo\LaminasDbDriverAsync\AsyncPdo\PdoWorkerPool as AsyncPdoWorkerPool;

class DefaultConfig implements Config
{
    public const DEFAULT_POOL_SIZE = 500;
    /**
     * @param AppConfigImpl $appConfig
     * @param array<string, mixed> $options
     * @param array<string, mixed> $poolOptions
     * @param array<string, mixed> $connectorOptions
     */
    public function __construct(
        protected AppConfig $appConfig,
        protected array $options = [],
        protected array $poolOptions = [],
        protected array $connectorOptions = [],
    )
    {
        if (!array_key_exists("max_connections", $this->poolOptions)) {
            $this->poolOptions["max_connections"] = $this->appConfig->get('db/connection/default/max_connections')
                ?? self::DEFAULT_POOL_SIZE;
        }
        if (!array_key_exists("worker_limit", $this->poolOptions)) {
            $this->poolOptions["worker_limit"] = $this->appConfig->get('db/connection/default/worker_limit')
                ?? AsyncPdoWorkerPool::DEFAULT_WORKER_LIMIT;
        }
    }

    protected ?MysqlConfig $mysqlConfig = null;
    public function mysqlConfig(): MysqlConfig
    {
        if ($this->mysqlConfig === null) {
            $this->mysqlConfig = new MysqlConfig(
                $this->appConfig->get('db/connection/default/hostname'),
                $this->appConfig->get('db/connection/default/port') ?? MysqlConfig::DEFAULT_PORT,
                $this->appConfig->get('db/connection/default/username'),
                $this->appConfig->get('db/connection/default/password'),
                $this->appConfig->get('db/connection/default/database'),
                null,
                $this->options['charset'] ?? MysqlConfig::DEFAULT_CHARSET,
                $this->options['collate'] ?? MysqlConfig::DEFAULT_COLLATE,
                $this->options['sql_mode'] ?? null,
                $this->options['compression'] ?? false,
                $this->options['key'] ?? '',
                $this->options['local-infile'] ?? false,
            );
        }
        return $this->mysqlConfig;
    }

    public function connectorOptions(): array
    {
        return $this->connectorOptions;
    }

    public function poolOptions(): array
    {
        return $this->poolOptions;
    }
}
