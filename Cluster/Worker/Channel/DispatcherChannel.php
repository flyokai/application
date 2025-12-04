<?php

namespace Flyokai\Application\Cluster\Worker\Channel;

use Amp\Cancellation;
use Amp\Cluster\Cluster;
use Amp\DeferredFuture;
use Amp\Pipeline\ConcurrentIterator;
use Wtsergo\AmpChannelDispatcher\DispatcherChannel as BaseDispatcherChannel;
use Wtsergo\AmpChannelDispatcher\Message;

class DispatcherChannel implements BaseDispatcherChannel
{
    protected DeferredFuture $onClose;

    public function __construct(
        private ConcurrentIterator $messageIterator
    )
    {
        $this->onClose = new DeferredFuture;
    }

    public function __destruct()
    {
        if (!$this->isClosed()) {
            $this->close();
        }
    }

    public function receive(?Cancellation $cancellation = null): mixed
    {
        if (!$this->messageIterator->continue($cancellation)) {
            return null;
        }
        /** @var Message $value */
        $value = $this->messageIterator->getValue();
        return $value;
    }

    public function send(mixed $data): void
    {
        Cluster::getChannel()->send($data);
    }

    public function close(): void
    {
        if (!$this->onClose->isComplete()) {
            $this->onClose->complete();
        }
    }

    public function isClosed(): bool
    {
        return $this->onClose->isComplete();
    }

    public function onClose(\Closure $onClose): void
    {
        $this->onClose->getFuture()->finally($onClose);
    }
}
