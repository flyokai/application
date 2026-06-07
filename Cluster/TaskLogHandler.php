<?php

namespace Flyokai\Application\Cluster;

use Amp\Sync\Channel;
use Amp\ForbidCloning;
use Amp\ForbidSerialization;
use Monolog\Handler\AbstractProcessingHandler;
use Monolog\LogRecord;
use Psr\Log\LogLevel;
use Flyokai\Application\Cluster\Task\TaskMessage;
use Flyokai\Application\Cluster\Task\TaskMessageType;

class TaskLogHandler extends AbstractProcessingHandler
{
    use ForbidCloning;
    use ForbidSerialization;

    public function __construct(
        private readonly Channel $channel,
        int|string|LogLevel $level = LogLevel::DEBUG,
        bool $bubble = false,
    ) {
        parent::__construct($level, $bubble);
    }

    protected function write(array|LogRecord $record): void
    {
        if ($record instanceof LogRecord
            && is_callable([$record, 'with'])
        ) {
            $record = $record->with(context: []);
        } elseif (isset($record['context'])) {
            $record['context'] = [];
        }
        $this->channel->send(new TaskMessage(TaskMessageType::Log, $record));
    }
}
