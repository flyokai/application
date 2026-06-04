<?php

namespace Flyokai\Application\Console\Command\Setup;

use Flyokai\ApplicationCore\Setup\Step\Installed as InstalledSteps;
use Flyokai\DataMate\Helper\SelfFactory;

class Upgrade extends AbstractSetup
{
    use SelfFactory;
    protected function configure()
    {
        $this->setName('upgrade');
        $this->setHelp("Example: upgrade");
        $this->setDefinition(
            $this->inputDefinition()
        );
    }

    protected function initInstalledSteps(InstalledSteps $installedSteps): void
    {
        if (defined('FLYOK_STORAGE_DIR')
            && file_exists(FLYOK_STORAGE_DIR.'/setup/steps.installed.php')
        ) {
            $steps = require FLYOK_STORAGE_DIR.'/setup/steps.installed.php';
            foreach ($steps as $step=>$flag) {
                if ($flag) $installedSteps->addStep($step);
            }
        } else {
            throw new \RuntimeException(
                'Application is not installed. Please run "flyok-setup install" first'
            );
        }
    }
}
