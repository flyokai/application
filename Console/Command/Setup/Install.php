<?php

namespace Flyokai\Application\Console\Command\Setup;

use Flyokai\ApplicationCore\Setup\Step\Installed as InstalledSteps;
use Flyokai\DataMate\Helper\SelfFactory;

class Install extends AbstractSetup
{
    use SelfFactory;
    protected function configure()
    {
        $this->setName('install');
        $this->setHelp("Example: install");
        $this->setDefinition(
            $this->inputDefinition()
        );
    }

    protected function initInstalledSteps(InstalledSteps $installedSteps): void
    {
        $installedSteps->clear();
    }
}
