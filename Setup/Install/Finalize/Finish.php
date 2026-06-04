<?php

namespace Flyokai\Application\Setup\Install\Finalize;

use Flyokai\ApplicationCore\Application\Config as AppConfig;
use Flyokai\ApplicationCore\Application\Config\ConfigPile as AppConfigPile;
use Flyokai\ApplicationCore\Setup\AbstractStep;
use Flyokai\ApplicationCore\Setup\Context;
use Flyokai\ApplicationCore\Setup\Step\Repeatable as StepRepeatable;

class Finish extends AbstractStep implements StepRepeatable
{
    /**
     * @param AppConfigPile $appConfig
     */
    public function __construct(
        protected AppConfig $appConfig
    )
    {
    }
    protected function _execute(Context $context): void
    {
        \Laminas\Config\Factory::toFile(FLYOK_CONFIG_FILE, $this->appConfig->local);
    }

}
