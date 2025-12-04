<?php

namespace Flyokai\Application\Setup\Step;

use Flyokai\Application\Setup\Step;

class AyePatrol implements Patrol
{
    public function canExecute(Step $step): bool
    {
        return true;
    }
}
