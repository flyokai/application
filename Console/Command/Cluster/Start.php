<?php

namespace Flyokai\Application\Console\Command\Cluster;

use Flyokai\Application\Console\AbstractCommand;
use Flyokai\DataMate\Helper\SelfFactory;

class Start extends AbstractCommand
{
    use SelfFactory;
    protected function configure()
    {
        $this->setName('start');
        $this->setHelp(<<<'EOT'
Example: cluster start
EOT
        );
        parent::configure();
    }
}
