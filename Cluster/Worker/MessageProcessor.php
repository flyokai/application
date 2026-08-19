<?php

namespace Flyokai\Application\Cluster\Worker;

use Amp\Cancellation;

interface MessageProcessor
{
    public function run(?Cancellation $cancellation = null);
}
