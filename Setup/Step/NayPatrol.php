<?php

namespace Flyokai\Application\Setup\Step;

use Flyokai\Application\Setup\Step;

class NayPatrol implements Patrol
{
    public function canExecute(Step $step): bool
    {
        return false;
    }
}
