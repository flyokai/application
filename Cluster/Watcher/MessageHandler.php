<?php

namespace Flyokai\Application\Cluster\Watcher;

use Amp\Cluster\ClusterWorkerMessage;

interface MessageHandler
{
    public function start(): void;
    public function canHandle(ClusterWorkerMessage $message): bool;
    public function handle(ClusterWorkerMessage $message): void;
}
