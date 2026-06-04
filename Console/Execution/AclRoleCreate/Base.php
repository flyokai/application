<?php

namespace Flyokai\Application\Console\Execution\AclRoleCreate;

use Amp\Injector\Meta\ParameterAttribute\FactoryParameter;
use Amp\Injector\Meta\ParameterAttribute\ServiceParameter;
use CuyZ\Valinor\Mapper\MappingError;
use Flyokai\Application\Acl\RoleManagement;
use Flyokai\Application\Acl\RoleManagementImpl;
use Flyokai\Application\Acl\RoleRepository;
use Flyokai\Application\Acl\RoleRepositoryImpl;
use Flyokai\Application\Application\AbortException;
use Flyokai\Application\Console\Execution\SymfonyContext;
use Flyokai\Application\Console\InputDefinition\AclRoleCreate\BaseTuner as MyInputDefinition;
use Flyokai\ApplicationCore\Exception\EntityNotFoundException;
use Flyokai\Generic\Execution;
use Flyokai\SymfonyConsole\Input\Helper\SelectionValidator;
use Flyokai\SymfonyConsole\Input\QuestionFactory;

/**
 * @implements Execution<SymfonyContext>
 */
class Base implements Execution
{
    public const SO_SKIP = 's';
    public const SO_UPDATE = 'u';
    public const SO_ABORT = 'a';
    protected SelectionValidator $soValidator;

    /**
     * @param RoleRepositoryImpl $repository
     * @param RoleManagementImpl $manager
     * @param \Closure(): SelectionValidator $selectionValidatorFactory
     * @param string $defaultSelectionAction
     */
    public function __construct(
        #[ServiceParameter] private readonly RoleRepository               $repository,
        #[ServiceParameter] private readonly RoleManagement               $manager,
        #[FactoryParameter(SelectionValidator::class)] protected \Closure $selectionValidatorFactory,
        protected string                                                  $defaultSelectionAction = self::SO_SKIP
    )
    {
        $this->soValidator = ($this->selectionValidatorFactory)([
            self::SO_SKIP => 'Skip',
            self::SO_UPDATE => 'Update',
            self::SO_ABORT => 'Abort',
        ]);
    }

    /**
     * @param SymfonyContext $context
     * @return void
     *
     * @throws AbortException
     * @throws MappingError
     * @throws \JsonException
     */
    public function execute(mixed $context): void
    {
        $this->_execute($context);
    }

    /**
     * @throws AbortException
     * @throws MappingError
     * @throws \JsonException
     */
    protected function _execute(SymfonyContext $context): void
    {
        $input = $context->input;
        $name = $input->getOption(MyInputDefinition::NAME);
        $resourcesArgument = $input->getArgument(MyInputDefinition::RESOURCES);
        $successMessage = sprintf('Role "%s" created successfully', $name);
        try {
            $role = $this->repository->get($name);
        } catch (EntityNotFoundException $e) {}
        if (isset($role)) {
            $action = $this->defaultSelectionAction;
            if ($input->isInteractive()) {
                $amplifiers['validator'] = $this->soValidator->validate(...);
                $action = $context->question->ask($input, $context->output, QuestionFactory::requiredQuestion(
                    sprintf('Role "%s" already exists: %s?', $name, $this->soValidator->selectionString()),
                    amplifiers: $amplifiers
                ));
            }
            if ($action=='s') {
                return;
            } elseif ($action=='a') {
                throw AbortException::userAbort();
            } else {
                $successMessage = sprintf('Role "%s" updated successfully', $name);
            }
        }
        $resources = [];
        foreach ($resourcesArgument as $__r) {
            $resources = array_merge(
                $resources,
                json_decode($__r, associative: true, flags: JSON_THROW_ON_ERROR)
            );
        }
        $this->manager->saveInput([
            'name' => $name,
            'resources' => $resources,
        ]);
        $context->output->writeln($successMessage);
    }

}
