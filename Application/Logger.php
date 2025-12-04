<?php

namespace Flyokai\Application\Application;

use Amp\Injector\Composition\Composition;
use Monolog\Handler\HandlerInterface;
use Psr\Log\LoggerInterface;

class Logger implements LoggerInterface
{
    private LoggerInterface $logger;

    /**
     * @param string $name
     * @param Composition<string, HandlerInterface> $handlers
     */
    public function __construct(
        string $name,
        Composition $handlers
    )
    {
        $this->logger = new \Monolog\Logger($name);
        foreach ($handlers as $handler) {
            $this->logger->pushHandler($handler);
        }
        $this->logger->useLoggingLoopDetection(false);
    }

    public function emergency(\Stringable|string $message, array $context = []): void
    {
        $this->logger->emergency($message, $context);
    }

    public function alert(\Stringable|string $message, array $context = []): void
    {
        $this->logger->alert($message, $context);
    }

    public function critical(\Stringable|string $message, array $context = []): void
    {
        $this->logger->critical($message, $context);
    }

    public function error(\Stringable|string $message, array $context = []): void
    {
        $this->logger->error($message, $context);
    }

    public function warning(\Stringable|string $message, array $context = []): void
    {
        $this->logger->warning($message, $context);
    }

    public function notice(\Stringable|string $message, array $context = []): void
    {
        $this->logger->notice($message, $context);
    }

    public function info(\Stringable|string $message, array $context = []): void
    {
        $this->logger->info($message, $context);
    }

    public function debug(\Stringable|string $message, array $context = []): void
    {
        $this->logger->debug($message, $context);
    }

    public function log($level, \Stringable|string $message, array $context = []): void
    {
        $this->logger->log($level, $message, $context);
    }
}
