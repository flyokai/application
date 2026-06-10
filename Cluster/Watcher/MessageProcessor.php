<?php

namespace Flyokai\Application\Cluster\Watcher;

use Amp\Cancellation;
use Amp\Cluster\ClusterWatcher;

interface MessageProcessor
{
    public function run(ClusterWatcher $clusterWatcher, ?Cancellation $cancellation = null);
}
