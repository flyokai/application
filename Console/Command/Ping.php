<?php

namespace Flyokai\Application\Console\Command;

use Amp\Injector\Container as AmpDiContainer;
use Amp\Injector\Meta\ParameterAttribute\ServiceParameter;
use Flyokai\Application\Acl\AclProvider;
use Flyokai\DataMate\Helper\SelfFactory;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

class Ping extends Command
{
    use SelfFactory;
    public function __construct(
        #[ServiceParameter] protected AmpDiContainer $diContainer,
        #[ServiceParameter] protected AclProvider $aclProvider,
        ?string $name = null
    )
    {
        parent::__construct($name);
    }

    protected function configure()
    {
        $this->setName('ping');
        $this->setHelp("Example: install ");
        parent::configure();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $this->aclProvider->get();
        $output->writeln('Pong!');
        return \Symfony\Component\Console\Command\Command::SUCCESS;
    }

}
