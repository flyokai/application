<?php

namespace Flyokai\Application\DB;

use Amp\Mysql\MysqlConfig;
use Flyokai\ApplicationCore\Application\Config as AppConfig;
use Flyokai\LaminasDbDriverAsync\AsyncPdo\PdoWorkerPool as AsyncPdoWorkerPool;

/**
 * Resolves the cluster's "infra" connection block — independent of
 * `db.connection.active`. Selection order:
 *
 *   1. `db.connection.infra` string selector → `db.connection.{value}.…`
 *   2. `db.connection.cluster.hostname` present → `db.connection.cluster.…`
 *   3. `db.connection.default.hostname` present → `db.connection.default.…`
 *   4. fall back to the currently-active block (preserves pre-Phase-9 behavior
 *      for installs that never ran `marketplace:remote:cluster-config:init`)
 *
 * Pre-Phase-9 single-block configs (only `db.connection.default`) keep working
 * via rule 3. Post-Phase-9 installs that ran `cluster-config:init` get the
 * `cluster` block via rule 2 and naturally point at the cluster's own MySQL
 * even when `active=shopware`.
 */
class InfraDefaultConfig implements InfraConfig
{
    public const DEFAULT_POOL_SIZE = 500;

    private string $connectionName;

    /**
     * @param array<string, mixed> $options
     * @param array<string, mixed> $poolOptions
     * @param array<string, mixed> $connectorOptions
     */
    public function __construct(
        protected AppConfig $appConfig,
        protected array $options = [],
        protected array $poolOptions = [],
        protected array $connectorOptions = [],
    ) {
        $this->connectionName = $this->resolveConnectionName();

        if (!array_key_exists('max_connections', $this->poolOptions)) {
            $this->poolOptions['max_connections'] = $this->appConfig->get($this->path('max_connections'))
                ?? self::DEFAULT_POOL_SIZE;
        }
        if (!array_key_exists('worker_limit', $this->poolOptions)) {
            $this->poolOptions['worker_limit'] = $this->appConfig->get($this->path('worker_limit'))
                ?? AsyncPdoWorkerPool::DEFAULT_WORKER_LIMIT;
        }
    }

    public function connectionName(): string
    {
        return $this->connectionName;
    }

    private function resolveConnectionName(): string
    {
        $explicit = $this->appConfig->get('db/connection/infra');
        if (is_string($explicit) && $explicit !== '' && $this->hasHost($explicit)) {
            return $explicit;
        }
        foreach (['cluster', 'default'] as $candidate) {
            if ($this->hasHost($candidate)) {
                return $candidate;
            }
        }
        // Last resort: same block as the data plane.
        $active = $this->appConfig->get('db/connection/active');
        return is_string($active) && $active !== ''
            ? $active
            : DefaultConfig::DEFAULT_CONNECTION_NAME;
    }

    private function hasHost(string $name): bool
    {
        $host = $this->appConfig->get('db/connection/' . $name . '/hostname');
        return is_string($host) && $host !== '';
    }

    private function path(string $leaf): string
    {
        return 'db/connection/' . $this->connectionName . '/' . $leaf;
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
