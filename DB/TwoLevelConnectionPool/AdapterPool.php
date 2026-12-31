<?php

namespace Flyokai\Application\DB\TwoLevelConnectionPool;

use Amp\CancelledException;
use Amp\DeferredCancellation;
use Amp\DeferredFuture;
use Amp\Future;
use Laminas\Db\Adapter\Adapter;
use function Amp\async;

class AdapterPool
{
    public const DEFAULT_FIRST_LEVEL_LIMIT = 200;
    public const DEFAULT_POOL_LIMIT = 1000;
    private int $pendingCount = 0;

    protected \SplQueue $waiting;
    protected \SplQueue $idleAdapters;
    protected DeferredCancellation $deferredCancellation;
    protected \Closure $push;

    private int $firstLimit;
    private int $limit;

    /** @var \SplObjectStorage<Adapter, int> */
    private \SplObjectStorage $adapterStorage;

    private Future $pendingAdapter;

    private int $createdCount = 0;

    public function __construct(
        protected \Closure $firstAdapterFactory,
        protected \Closure $secondAdapterFactory,
        int                $firstLimit = self::DEFAULT_FIRST_LEVEL_LIMIT,
        int                $limit = self::DEFAULT_POOL_LIMIT,
    ) {
        $this->limit = $limit;
        $this->firstLimit = $firstLimit;
        $this->adapterStorage = new \SplObjectStorage();
        $this->idleAdapters = $idleAdapters = new \SplQueue();
        $this->waiting = $waiting = new \SplQueue();

        $this->deferredCancellation = new DeferredCancellation();

        $this->push = static function (Adapter $adapter) use ($waiting, $idleAdapters): void {
            if ($waiting->isEmpty()) {
                $idleAdapters->push($adapter);
            } else {
                $waiting->dequeue()->complete($adapter);
            }
        };
    }

    public function __destruct()
    {
        if ($this->isRunning()) {
            $this->deferredCancellation->cancel();
        }
    }

    public function isRunning(): bool
    {
        return !$this->deferredCancellation->isCancelled();
    }

    public function isIdle(): bool
    {
        return $this->idleAdapters->count() > 0 || $this->adapterStorage->count() < $this->limit;
    }

    public function getLimit(): int
    {
        return $this->limit;
    }

    public function getFirstLimit(): int
    {
        return $this->firstLimit;
    }

    public function getAdaptersCount(): int
    {
        return $this->adapterStorage->count() + $this->pendingCount;
    }

    public function getIdleAdaptersCount(): int
    {
        return $this->idleAdapters->count();
    }

    public function getAdapter(): PooledAdapter
    {
        return new PooledAdapter($this->pull(), $this->push);
    }

    /**
     * @throws \RuntimeException
     */
    private function pull(): Adapter
    {
        if (!$this->isRunning()) {
            throw new \RuntimeException("The pool was shut down");
        }

        do {
            if ($this->idleAdapters->isEmpty()) {
                /** @var DeferredFuture<Adapter|null> $deferredFuture */
                $deferredFuture = new DeferredFuture;
                $this->waiting->enqueue($deferredFuture);

                if ($this->getAdaptersCount() < $this->limit) {
                    // Max ObjectManager count has not been reached, so create another.
                    $this->pendingCount++;

                    $firstFactory = $this->firstAdapterFactory;
                    $secondFactory = $this->secondAdapterFactory;
                    $firstLimit = $this->firstLimit;
                    $pending = &$this->pendingCount;
                    $createdCount = &$this->createdCount;
                    $cancellation = $this->deferredCancellation->getCancellation();
                    $adapterStorage = $this->adapterStorage;
                    $future = async(static function ()
                    use (&$pending, &$createdCount, $firstFactory, $secondFactory,
                        $firstLimit, $adapterStorage, $cancellation)
                    : Adapter
                    {
                        try {
                            $adapter = $firstLimit>$createdCount++
                                ? $firstFactory($cancellation)
                                : $secondFactory($cancellation);
                        } catch (CancelledException) {
                            throw new \RuntimeException('The pool shut down before the task could be executed');
                        } finally {
                            $pending--;
                        }

                        $adapterStorage->attach($adapter, 0);
                        return $adapter;
                    });

                    $waiting = $this->waiting;
                    $deferredCancellation = $this->deferredCancellation;
                    $future
                        ->map($this->push)
                        ->catch(static function (\Throwable $e) use ($deferredCancellation, $adapterStorage, $deferredFuture): void {
                            $deferredCancellation->cancel();
                            $deferredFuture->error($e);
                        })
                        ->ignore()
                    ;
                }

                $adapter = $deferredFuture->getFuture()->await();
            } else {
                $adapter = $this->idleAdapters->shift();
            }

            if ($adapter === null) {
                continue;
            }

            return $adapter;

            \assert($adapter instanceof Adapter);

            $this->adapterStorage->detach($adapter);
        } while (true);
    }
}
