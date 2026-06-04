<?php

namespace Flyokai\Application\Cluster;

use Amp\Cluster\Internal\WorkerMessage;
use Amp\Cluster\Internal\WorkerMessageType;
use Amp\Sync\Channel;
use Amp\ForbidCloning;
use Amp\ForbidSerialization;
use Monolog\Handler\AbstractProcessingHandler;
use Monolog\LogRecord;
use Psr\Log\LogLevel;

class ClusterLogHandler extends AbstractProcessingHandler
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
        $exception = $record['context']['exception']??'';
        $context = [];
        if ($exception) {
            $context['exception'] = "$exception";
        }
        if ($record instanceof LogRecord
            && is_callable([$record, 'with'])
        ) {
            $record = $record->with(context: $context);
        } elseif (isset($record['context'])) {
            $record['context'] = $context;
        }
        $this->channel->send(new WorkerMessage(WorkerMessageType::Log, $record));
    }
}
