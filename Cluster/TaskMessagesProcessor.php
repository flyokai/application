<?php

namespace Flyokai\Application\Cluster;

use Flyokai\Application\Cluster\Task\TaskMessage;
use Flyokai\Application\Cluster\Task\TaskMessageType;
use Psr\Log\LoggerInterface as PsrLogger;
use Monolog\Logger;

class TaskMessagesProcessor
{
    public function __construct(
        protected PsrLogger $logger
    ) {
    }

    public function processTaskMessages($cancellation, $execution): void
    {
        try {
            $cancellation = $cancellation->getCancellation();
            $channel = $execution->getChannel();
            while (null !== $message = $channel->receive($cancellation)) {
                if ($message instanceof TaskMessage) {
                    match ($message->type) {
                        TaskMessageType::Log => $this->processLogMessage($message)
                    };
                }
            }
        } catch (\Throwable $e) {
        }
    }

    protected function processLogMessage($message): void
    {
        $logger = $this->logger;
        /** @var \Monolog\LogRecord $logRecord */
        $logRecord = $message->data;
        $logger->addRecord(
            level: $logRecord['level']?? Logger::DEBUG,
            message: $logRecord['message']??'',
            context: $logRecord['context']??[],
            datetime: $logRecord['datetime']??null
        );
    }
}
