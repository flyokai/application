<?php

namespace Flyokai\Application\Console\Execution\AclRoleDelete;

use Amp\Injector\Meta\ParameterAttribute\ServiceParameter;
use Flyokai\Application\Acl\RoleRepository;
use Flyokai\Application\Acl\RoleRepositoryImpl;
use Flyokai\Application\Console\Execution\SymfonyContext;
use Flyokai\Application\Console\InputDefinition\AclRoleCreate\BaseTuner;
use Flyokai\Generic\Execution;

/**
 * @implements Execution<SymfonyContext>
 */
class Base implements Execution
{
    /**
     * @param RoleRepositoryImpl $repository
     */
    public function __construct(
        #[ServiceParameter] private RoleRepository $repository,
    )
    {
    }

    /**
     * @param SymfonyContext $context
     * @return void
     */
    public function execute(mixed $context): void
    {
        $this->_execute($context);
    }

    protected function _execute(SymfonyContext $context): void
    {
        $name = $context->input->getArgument(BaseTuner::NAME);
        $this->repository->delete($name);
        $context->output->writeln(sprintf('The role "%s" deleted successfully.', $name));
    }

}
