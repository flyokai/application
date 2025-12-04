<?php

namespace Flyokai\Application\Console\Command\Setup;

use Flyokai\Application\Setup\Step\Installed as InstalledSteps;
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
        if (defined('FTSU_STORAGE_DIR')
            && file_exists(FTSU_STORAGE_DIR.'/setup/steps.installed.php')
        ) {
            $steps = require FTSU_STORAGE_DIR.'/setup/steps.installed.php';
            foreach ($steps as $step=>$flag) {
                if ($flag) $installedSteps->addStep($step);
            }
        } else {
            throw new \RuntimeException(
                'Application is not installed. Please run "ftsu-setup install" first'
            );
        }
    }
}
