<?php

namespace Flyokai\Application\Cluster\Task;

enum TaskMessageType
{
    case Pong;
    case Data;
    case Log;
}
