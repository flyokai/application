<?php

namespace Flyokai\Application\Console\Command\Cluster;

use Flyokai\Application\Console\AbstractCommand;
use Flyokai\DataMate\Helper\SelfFactory;

class Restart extends AbstractCommand
{
    use SelfFactory;
    protected function configure()
    {
        $this->setName('restart');
        $this->setHelp(<<<'EOT'
Example: cluster restart
EOT
        );
        parent::configure();
    }
}
