<?php

namespace Flyokai\Application\Setup\Upgrade\Finalize;

use Flyokai\Application\Setup\AbstractStep;
use Flyokai\Application\Setup\Context;
use Flyokai\Application\Setup\Step\Repeatable as StepRepeatable;

class DbFinish extends AbstractStep implements StepRepeatable
{
    protected function _execute(Context $context): void
    {
        $context->getDbHelper()->finishSetup();
    }

}
