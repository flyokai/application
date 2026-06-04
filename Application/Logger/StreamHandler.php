<?php

namespace Flyokai\Application\Application\Logger;

use Amp\Cluster\Cluster;
use Amp\Log\ConsoleFormatter;
use Monolog\Formatter\FormatterInterface;
use Monolog\Handler\ProcessableHandlerInterface;
use Monolog\Handler\FormattableHandlerInterface;
use Monolog\Handler\HandlerInterface;
use Monolog\Handler\AbstractProcessingHandler;
use Amp\Injector\Composition\Composition;
use Amp\ByteStream;
use Amp\Log\StreamHandler as AmpLogStreamHandler;
use Monolog\Level;
use Monolog\LogRecord;
use Monolog\Processor\ProcessorInterface;
use Flyokai\Application\Cluster\ClusterLogHandler;
use function Flyokai\DataMate\getObjectPrivateProperty;
use Amp\File;

/**
 * @phpstan-import-type Record from \Monolog\Logger
 */
class StreamHandler implements ProcessableHandlerInterface, FormattableHandlerInterface, HandlerInterface
{
    private ?AbstractProcessingHandler $logHandler = null;

    /**
     * @param FormatterInterface $formatter
     * @param Composition<string, ProcessorInterface|callable(Record): Record> $processors
     */
    public function __construct(
        protected FormatterInterface $formatter,
        protected Composition $processors,
        protected ?string $file = null
    )
    {
    }

    public function setFile(string $file): self
    {
        if ($this->logHandler !== null) {
            throw new \RuntimeException('Cannot switch logger handler: already initialized');
        }
        $this->file = $file;
        return $this;
    }

    public function logHandler(): AbstractProcessingHandler
    {
        if ($this->logHandler === null) {
            if (Cluster::isWorker()) {
                $cluster = Cluster::getChannel();
                $clusterIpc = getObjectPrivateProperty($cluster, 'ipcChannel');
                $this->logHandler = new ClusterLogHandler($clusterIpc);
            } elseif ($this->file !== null) {
                $this->logHandler = new AmpLogStreamHandler(File\openFile($this->file, "a"));
            } else {
                $this->logHandler = new AmpLogStreamHandler(ByteStream\getStdout());
            }
            foreach ($this->processors as $processor) {
                $this->logHandler->pushProcessor($processor);
            }
            $this->logHandler->setFormatter($this->formatter);
        }
        return $this->logHandler;
    }

    public function setFormatter(FormatterInterface $formatter): HandlerInterface
    {
        return $this->logHandler()->setFormatter($formatter);
    }

    public function getFormatter(): FormatterInterface
    {
        return $this->logHandler()->getFormatter();
    }

    public function isHandling(LogRecord $record): bool
    {
        return $this->logHandler()->isHandling($record);
    }

    public function handle(LogRecord $record): bool
    {
        return $this->logHandler()->handle($record);
    }

    public function handleBatch(array $records): void
    {
        $this->logHandler()->handleBatch($records);
    }

    public function getLevel(): Level
    {
        return $this->logHandler()->getLevel();
    }

    public function setLevel($level): self
    {
        $this->logHandler()->setLevel($level);
        return $this;
    }

    public function close(): void
    {
        $this->logHandler()->close();
    }

    public function pushProcessor(callable $callback): HandlerInterface
    {
        return $this->logHandler()->pushProcessor($callback);
    }

    public function popProcessor(): callable
    {
        return $this->logHandler()->popProcessor();
    }

}
