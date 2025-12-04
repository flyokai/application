<?php

namespace Flyokai\Application\Cluster\Channel;

use Amp\Pipeline\ConcurrentIterator;
use Amp\Pipeline\Queue;
use Revolt\EventLoop;
use Wtsergo\AmpChannelDispatcher\DispatcherChannel as BaseDispatcherChannel;
use Wtsergo\AmpChannelDispatcher\Dispatcher;
use Wtsergo\AmpChannelDispatcher\DispatcherException;

trait MessageHandlerTrait
{
    protected Queue $messageQueue;
    protected ConcurrentIterator $messageIterator;

    private function init()
    {
        $this->messageQueue = new Queue();
        $this->messageIterator = $this->messageQueue->iterate();
    }

    private bool $started = false;
    private bool $stopped = false;
    public function start(): void
    {
        if ($this->stopped) {
            throw new DispatcherException('Message handler was stopped.');
        }
        if (!$this->started) {
            $this->init();
            $dispatcher = $this->dispatcher();
            EventLoop::queue(static function () use ($dispatcher) {
                $dispatcher->run();
            });

            $this->started = true;
        }
    }
    public function stop(): void
    {
        if (!$this->stopped) {
            if (isset($this->messageQueue) && !$this->messageQueue->isComplete()) {
                $this->messageQueue->complete();
            }
            $this->dispatcher?->stop();
            $this->stopped = true;
        }
    }

    public function __destruct()
    {
        $this->stop();
        $this->dispatcher?->stop();
    }

    public function getDispatcher(): ?Dispatcher
    {
        return $this->dispatcher ?? throw new DispatcherException('Dispatcher is not setup '.static::class);
    }

    public function getDispatcherChannel(): ?BaseDispatcherChannel
    {
        return $this->dispatcherChannel ?? throw new DispatcherException('Dispatcher channel is not setup');
    }

    private ?Dispatcher $dispatcher=null;
    private function dispatcher(): Dispatcher
    {
        return $this->dispatcher ??= ($this->dispatcherFactory)(
            channel: $this->dispatcherChannel(),
            requestHandler: $this->requestHandler,
            errorHandler: $this->errorHandler,
            contextFactory: $this->contextFactory,
            logger: $this->logger,
        );
    }

    private ?BaseDispatcherChannel $dispatcherChannel=null;
    private function dispatcherChannel(): BaseDispatcherChannel
    {
        return $this->dispatcherChannel ??= ($this->dispatcherChannelFactory)(messageIterator: $this->messageIterator);
    }
}
