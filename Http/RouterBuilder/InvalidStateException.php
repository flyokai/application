<?php

namespace Flyokai\Application\Http\RouterBuilder;

use Flyokai\Application\Http\RouterBuilder;

class InvalidStateException extends \Flyokai\Generic\Builder\InvalidStateException
{
    public static function builderClass(): string
    {
        return RouterBuilder::class;
    }
}
