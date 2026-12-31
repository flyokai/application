<?php

namespace Flyokai\Application\DB;

use Flyokai\ApplicationCore\DB\ConnectionPool;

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
    // Class-level (not instance-level) so multiple injection sites that resolve to the same
    // logical DB share one LinkPool. The DI alias `ConnectionPool::class => AsyncMysqliConnectionPool::class`
    // produces a separate singleton key from `AsyncMysqliConnectionPool::class` itself, so
    // those two sites otherwise end up with different instances of this class — the original
    // code papered over that with a function-local `static $pool`. The array is keyed by
    // host:port:database:user so the data-plane pool and the InfraAsyncMysqliConnectionPool
    // (different DB) maintain independent LinkPools instead of cross-poisoning the shared one.
    /** @var array<string, LinkPool> */
    protected static array $sharedPools = [];
    public function __construct(protected Config $config)
    {
        $this->linkFactory = $this->linkFactory(...);
        $this->registerDebugSignalHandlerOnce();
    }

    /**
     * Install a SIGUSR1 signal handler once per process. On receipt, dumps the LinkPool's
     * per-acquire trace to error_log so we can find the leak even on processes that don't
     * serve HTTP (e.g. the cluster master).
     *
     *   pgrep -f 'flyok-cluster start' | xargs kill -USR1
     *   # then `tail -F flyok-out.log` for [link-pool] DUMP entries
     */
    private function registerDebugSignalHandlerOnce(): void
    {
        static $installed = false;
        if ($installed || !function_exists('pcntl_signal') || !defined('SIGUSR1')) {
            return;
        }
        $installed = true;
        // Some processes (the cluster master is the canonical example) don't have an active
        // Revolt event loop at the time this constructor runs, so onSignal() may throw. Catch
        // and fall back to pcntl_signal() registration so SIGUSR1 still triggers a dump.
        try {
            // Unreferenced: a debug hook must not keep the worker's event loop alive after shutdown.
            \Revolt\EventLoop::unreference(
                \Revolt\EventLoop::onSignal(SIGUSR1, fn() => self::dumpAcquireTrace())
            );
            return;
        } catch (\Throwable) {
            // ignore; fall through to pcntl_signal
        }
        \pcntl_async_signals(true);
        \pcntl_signal(SIGUSR1, static fn() => self::dumpAcquireTrace());
    }

    private static function dumpAcquireTrace(): void
    {
        foreach (self::$sharedPools as $key => $pool) {
            $snapshot = $pool->snapshot();
            $trace = $pool->acquireTrace();
            error_log(sprintf(
                '[link-pool] DUMP pid=%d key=%s snapshot=%s',
                getmypid(),
                $key,
                json_encode($snapshot),
            ));
            foreach ($trace as $serial => $entry) {
                error_log(sprintf(
                    '[link-pool] DUMP pid=%d key=%s serial=%d age=%.1fs fiber=%d trace=%s',
                    getmypid(),
                    $key,
                    $serial,
                    $entry['age_s'],
                    $entry['fiber_id'],
                    $entry['trace'],
                ));
            }
        }
    }

    /**
     * Debug-only — returns this instance's LinkPool stats, or null if it hasn't lazily
     * instantiated yet. Consumed by the /_flyok-debug/pool-state HTTP endpoint.
     * @return array<string, int>|null
     */
    public function debugSnapshot(): ?array
    {
        return (self::$sharedPools[$this->poolKey()] ?? null)?->snapshot();
    }

    /**
     * Debug-only — returns the per-acquire trace map for this instance's LinkPool. Each entry
     * has the call site that acquired the link and how long it's been held. Used to find leaks.
     * @return array<int, array{age_s: float, fiber_id: int, trace: string}>|null
     */
    public function debugAcquireTrace(): ?array
    {
        return (self::$sharedPools[$this->poolKey()] ?? null)?->acquireTrace();
    }

    /**
     * Stable identity for the underlying LinkPool: same DB coords ⇒ shared pool.
     * Distinct DBs (data-plane vs infra) ⇒ separate pools.
     */
    private function poolKey(): string
    {
        $mc = $this->config->mysqlConfig();
        return $mc->getHost() . ':' . $mc->getPort() . '/' . $mc->getDatabase() . '@' . $mc->getUser();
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
        $key = $this->poolKey();
        if (!isset(self::$sharedPools[$key])) {
            self::$sharedPools[$key] = new LinkPool(
                linkFactory: $this->linkFactory,
                limit: $this->config->poolOptions()['max_connections'] ?? DefaultConfig::DEFAULT_POOL_SIZE
            );
        }
        $connection = new AsyncMysqliConnection(self::$sharedPools[$key]->getLink());
        $driver = new MysqliDriver($connection);
        $platform = new MysqlPlatform($driver);
        $adapter = new Adapter($driver, $platform);
        return $adapter;
    }

}
