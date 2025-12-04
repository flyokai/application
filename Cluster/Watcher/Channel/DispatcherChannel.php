<?php

namespace Flyokai\Application\Cluster\Watcher\Channel;

use Amp\Cancellation;
use Amp\Cluster\ClusterWorker;
use Amp\Cluster\ClusterWorkerMessage;
use Amp\DeferredFuture;
use Amp\Pipeline\ConcurrentIterator;
use Wtsergo\AmpChannelDispatcher\DispatcherChannel as BaseDispatcherChannel;
use Wtsergo\AmpChannelDispatcher\DispatcherException;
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
        /** @var ClusterWorkerMessage $value */
        $value = $this->messageIterator->getValue();
        if ($value instanceof ClusterWorkerMessage) {
            /** @var Message $data */
            $data = $value->getData();
            $data->setAttribute('worker', $value->getWorker());
        } else {
            $data = $value;
        }
        return $data;
    }

    public function send(mixed $data): void
    {
        if ($data instanceof Message) {
            if (!($worker = $data->getAttribute('worker'))
                || !$worker instanceof ClusterWorker
            ) {
                throw new DispatcherException('Message expected to have worker attribute');
            }
            $worker->send($data);
        }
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
