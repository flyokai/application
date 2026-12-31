<?php

namespace Flyokai\Application\Console\InputDefinition\AclRoleDelete;

use Flyokai\Generic\State;
use Flyokai\Generic\Tuner;
use Flyokai\SymfonyConsole\InputDefinition\DefinitionState;
use Flyokai\SymfonyConsole\InputDefinition\RequiredArgument;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputDefinition;

/**
 * @implements Tuner<InputDefinition>
 */
class BaseTuner implements Tuner
{
    public const NAME = 'name';
    /**
     * @param DefinitionState $state
     * @return DefinitionState
     */
    public function tune(State $state): State
    {
        $inputDefinition = $state->get();
        $inputDefinition->addArgument(new RequiredArgument(
            name: self::NAME,
            mode: InputArgument::REQUIRED,
            description: 'Role name',
            inputRequired: true,
        ));
        return $state;
    }
}
