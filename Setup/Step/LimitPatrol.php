<?php

namespace Flyokai\Application\Setup\Step;

use Flyokai\Application\Setup\Step;
use Flyokai\Application\Setup\StepContainer;

class LimitPatrol implements Patrol
{
    public function __construct(
        protected Installed $installedSteps
    ) {
    }

    public function canExecute(Step $step): bool
    {
        return $step instanceof Repeatable
            || $step instanceof StepContainer
            || !$this->installedSteps->isInstalled($step);
    }
}
