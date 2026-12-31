<?php

namespace Flyokai\Application\Http;

enum ServerRunnerStatus
{
    case None;
    case Starting;
    case Started;
    case Stopping;
    case Stopped;
}
