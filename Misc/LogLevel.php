<?php

namespace Flyokai\Application\Misc;

enum LogLevel: string
{
    use \Flyokai\DataMate\Helper\StringEnumTrait;

    case EMERGENCY = 'emergency';
    case ALERT     = 'alert';
    case CRITICAL  = 'critical';
    case ERROR     = 'error';
    case WARNING   = 'warning';
    case NOTICE    = 'notice';
    case INFO      = 'info';
    case DEBUG     = 'debug';
}
