<?php

namespace Flyokai\Application\Console\Command\Acl;

use Flyokai\Application\Console\AbstractCommand;
use Flyokai\DataMate\Helper\SelfFactory;

class RoleDelete extends AbstractCommand
{
    use SelfFactory;
    protected function configure()
    {
        $this->setName('acl:role:delete');
        $this->setHelp(<<<'EOT'
Example: acl:role:create --name 'role_name'
EOT
        );
        parent::configure();
    }
}
