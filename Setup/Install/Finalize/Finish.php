<?php

namespace Flyokai\Application\Setup\Install\Finalize;

use Flyokai\Application\Application\Config as AppConfig;
use Flyokai\Application\Application\Config\ConfigPile as AppConfigPile;
use Flyokai\Application\Setup\AbstractStep;
use Flyokai\Application\Setup\Context;
use Flyokai\Application\Setup\Step\Repeatable as StepRepeatable;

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
