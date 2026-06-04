<?php

namespace Flyokai\Application\Console\InputDefinition\AclRoleCreate;

use Flyokai\Generic\State;
use Flyokai\Generic\Tuner;
use Flyokai\SymfonyConsole\InputDefinition\DefinitionState;
use Flyokai\SymfonyConsole\InputDefinition\RequiredArgument;
use Flyokai\SymfonyConsole\InputDefinition\RequiredOption;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputDefinition;
use Symfony\Component\Console\Input\InputOption;

/**
 * @implements Tuner<InputDefinition>
 */
class BaseTuner implements Tuner
{
    public const NAME = 'name';
    public const RESOURCES = 'resources';
    /**
     * @param DefinitionState $state
     * @return DefinitionState
     */
    public function tune(State $state): State
    {
        $inputDefinition = $state->get();
        $inputDefinition->addOption(new RequiredOption(
            name: self::NAME,
            shortcut: null,
            mode: InputOption::VALUE_REQUIRED,
            description: 'Role name',
            default: null,
        ));
        $inputDefinition->addArgument(new RequiredArgument(
            name: self::RESOURCES,
            mode: InputArgument::OPTIONAL|InputArgument::IS_ARRAY,
            description: 'Role resources json',
            inputRequired: true,
        ));
        return $state;
    }
}
