<?php

namespace Flyokai\Application\Cluster\Worker;

interface MessageHandler
{
    public function start(): void;
    public function canHandle(mixed $message): bool;
    public function handle(mixed $message): void;
}
