<?php

namespace Flyokai\Application\DB;

use Amp\Mysql\MysqlConfig;
use Flyokai\ApplicationCore\Application\Config as AppConfig;
use Flyokai\ApplicationCore\Application\Config\ConfigPile as AppConfigImpl;
use Flyokai\LaminasDbDriverAmp\Connection as AmpConnection;
use Flyokai\LaminasDbDriverAsync\AsyncPdo\PdoWorkerPool as AsyncPdoWorkerPool;

class DefaultConfig implements Config
{
    public const DEFAULT_POOL_SIZE = 500;
    public const DEFAULT_CONNECTION_NAME = 'default';

    private string $activeConnectionName;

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
        // Honor db/connection/active selector (added Phase 9 of marketplace-local-split
        // so the cluster can be flipped between its own DB and the Shopware DB without
        // editing the connection block). Missing/empty → fall back to "default".
        $active = $this->appConfig->get('db/connection/active');
        $this->activeConnectionName = is_string($active) && $active !== ''
            ? $active
            : self::DEFAULT_CONNECTION_NAME;

        if (!array_key_exists("max_connections", $this->poolOptions)) {
            $this->poolOptions["max_connections"] = $this->appConfig->get($this->path('max_connections'))
                ?? self::DEFAULT_POOL_SIZE;
        }
        if (!array_key_exists("worker_limit", $this->poolOptions)) {
            $this->poolOptions["worker_limit"] = $this->appConfig->get($this->path('worker_limit'))
                ?? AsyncPdoWorkerPool::DEFAULT_WORKER_LIMIT;
        }
    }

    public function activeConnectionName(): string
    {
        return $this->activeConnectionName;
    }

    private function path(string $leaf): string
    {
        return 'db/connection/' . $this->activeConnectionName . '/' . $leaf;
    }

    protected ?MysqlConfig $mysqlConfig = null;
    public function mysqlConfig(): MysqlConfig
    {
        if ($this->mysqlConfig === null) {
            $this->mysqlConfig = new MysqlConfig(
                $this->appConfig->get($this->path('hostname')),
                $this->appConfig->get($this->path('port')) ?? MysqlConfig::DEFAULT_PORT,
                $this->appConfig->get($this->path('username')),
                $this->appConfig->get($this->path('password')),
                $this->appConfig->get($this->path('database')),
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
