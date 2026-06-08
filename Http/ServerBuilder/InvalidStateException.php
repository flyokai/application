<?php

namespace Flyokai\Application\Http\ServerBuilder;

use Flyokai\Application\Http\ServerBuilder;

class InvalidStateException extends \Flyokai\Generic\Builder\InvalidStateException
{
    public static function builderClass(): string
    {
        return ServerBuilder::class;
    }
}
