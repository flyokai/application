<?php

namespace Flyokai\Application\Console\Command\Worker;

use Flyokai\Application\Console\AbstractCommand;
use Flyokai\DataMate\Helper\SelfFactory;

class Start extends AbstractCommand
{
    use SelfFactory;
    protected function configure()
    {
        $this->setName('worker:start');
        $this->setHelp(<<<'EOT'
Example: worker:start
EOT
        );
        parent::configure();
    }
}
