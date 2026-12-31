<?php

namespace Flyokai\Application\Console\Command\Acl;

use Flyokai\Application\Console\AbstractCommand;
use Flyokai\DataMate\Helper\SelfFactory;

class RoleCreate extends AbstractCommand
{
    use SelfFactory;
    protected function configure()
    {
        $this->setName('acl:role:create');
        $this->setHelp(<<<'EOT'
Example: acl:role:create --name 'role_name' '["res1", "res2"]' '{"res3": ["create","update"], "res4": ["read"], "res5": []}'
EOT
        );
        parent::configure();
    }
}
