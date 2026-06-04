<?php

namespace Flyokai\Application\Http\ServerRunner;

use Flyokai\Application\Http\ServerRunner;

class InvalidStateException extends \Flyokai\Generic\Builder\InvalidStateException
{
    public static function builderClass(): string
    {
        return ServerRunner::class;
    }
}
