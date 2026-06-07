<?php

namespace Flyokai\Application\Console\Input\AclRoleCreate;

use Flyokai\Application\Console\InputDefinition\AclRoleCreate\BaseTuner as MyInputDefinition;
use Flyokai\Generic\State;
use Flyokai\Generic\Tuner;
use Flyokai\SymfonyConsole\Input\InputState;
use Symfony\Component\Console\Input\InputInterface;

/**
 * @implements Tuner<InputInterface>
 */
class BaseTuner
{
    /**
     * @param InputState $state
     * @return InputState
     */
    public function tune(State $state): InputState
    {
        $state = $this->tuneOptions($state);
        $state = $this->tuneArguments($state);

        return $state;
    }

    /**
     * @param InputState $state
     * @return InputState
     */
    protected function tuneOptions(State $state): InputState
    {
        $inputRequired = [
            MyInputDefinition::NAME
        ];
        $state->getRequiredOptionHandler()->handleOptions($inputRequired);
        return $state;
    }

    /**
     * @param InputState $state
     * @return InputState
     */
    protected function tuneArguments(State $state): InputState
    {
        $requiredArguments = [
            MyInputDefinition::RESOURCES
        ];
        $state->getRequiredArgumentHandler()->handleArguments($requiredArguments);
        return $state;
    }
}
