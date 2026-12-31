<?php

namespace Flyokai\Application\Console\Command\Cluster;

use Flyokai\Application\Console\AbstractCommand;
use Flyokai\DataMate\Helper\SelfFactory;

class Stop extends AbstractCommand
{
    use SelfFactory;
    protected function configure()
    {
        $this->setName('stop');
        $this->setHelp(<<<'EOT'
Example: cluster stop
EOT
        );
        parent::configure();
    }
}
