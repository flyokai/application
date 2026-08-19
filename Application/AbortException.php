<?php

namespace Flyokai\Application\Application;

class AbortException extends \Exception
{
    public static function userAbort()
    {
        return new self('User aborted further execution');
    }
}
