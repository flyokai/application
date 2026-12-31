<?php

namespace Flyokai\Application\Cluster\Watcher;

use Amp\Cancellation;
use Amp\Cluster\ClusterWatcher;
use Amp\Injector\Composition\Composition;
use Amp\Injector\Meta\ParameterAttribute\ServiceParameter;
use Psr\Log\LoggerInterface;

class MessageProcessorImpl implements MessageProcessor
{
    /**
     * @param Composition<class-string, MessageHandler> $handlers
     */
    public function __construct(
        #[ServiceParameter] private readonly LoggerInterface $logger,
        private readonly Composition $handlers
    )
    {
    }

    public function run(ClusterWatcher $clusterWatcher, ?Cancellation $cancellation = null)
    {
        try {
            $this->_run($clusterWatcher, $cancellation);
        } catch (\Amp\Sync\ChannelException) {

        }
    }

    protected function _run(ClusterWatcher $clusterWatcher, ?Cancellation $cancellation = null)
    {
        foreach ($this->handlers as $handler) {
            $handler->start();
        }
        foreach ($clusterWatcher->getMessageIterator() as $message) {
            $found = false;
            foreach ($this->handlers as $handler) {
                if ($handler->canHandle($message)) {
                    $found = true;
                    $handler->handle($message);
                }
            }
            if (!$found) {
                $this->logger?->error(sprintf(
                    'Cannot handle cluster watcher message with data: %s', \get_debug_type($message)
                ));
            }
        }
    }
}
