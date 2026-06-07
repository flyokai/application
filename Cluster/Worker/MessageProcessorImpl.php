<?php

namespace Flyokai\Application\Cluster\Worker;

use Amp\Cancellation;
use Amp\Injector\Composition\Composition;
use Amp\Injector\Meta\ParameterAttribute\ServiceParameter;
use Psr\Log\LoggerInterface;
use Amp\Cluster\Cluster;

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

    public function run(?Cancellation $cancellation = null)
    {
        try {
            $this->_run($cancellation);
        } catch (\Amp\Sync\ChannelException) {
        }
    }

    protected function _run(?Cancellation $cancellation = null)
    {
        foreach ($this->handlers as $handler) {
            $handler->start();
        }
        while (($message = Cluster::getChannel()->receive($cancellation))) {
            $found = false;
            foreach ($this->handlers as $handler) {
                if ($handler->canHandle($message)) {
                    $found = true;
                    $handler->handle($message);
                }
            }
            if (!$found) {
                $this->logger?->error(sprintf(
                    'Cannot handle cluster message with data: %s', \get_debug_type($message)
                ));
            }
        }
    }
}
