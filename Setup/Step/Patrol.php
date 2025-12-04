<?php

namespace Flyokai\Application\Setup\Step;

use Flyokai\Application\Setup\Step;

interface Patrol
{
    public function canExecute(Step $step): bool;
}
