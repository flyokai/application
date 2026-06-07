<?php

namespace Flyokai\Application\Cluster\Task;

class TaskMessage
{
    public function __construct(
        public readonly TaskMessageType $type,
        public readonly mixed $data,
    ) {
    }
}
