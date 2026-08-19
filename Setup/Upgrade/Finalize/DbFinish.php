<?php

namespace Flyokai\Application\Setup\Upgrade\Finalize;

use Flyokai\ApplicationCore\Setup\AbstractStep;
use Flyokai\ApplicationCore\Setup\Context;
use Flyokai\ApplicationCore\Setup\Step\Repeatable as StepRepeatable;

class DbFinish extends AbstractStep implements StepRepeatable
{
    protected function _execute(Context $context): void
    {
        \assert($context instanceof \Flyokai\Application\Setup\DbContext);
        $context->getDbHelper()->finishSetup();
    }

}
