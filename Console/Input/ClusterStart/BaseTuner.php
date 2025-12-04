<?php

namespace Flyokai\Application\Console\Input\ClusterStart;

use Flyokai\Application\Console\InputDefinition\ClusterStart\BaseTuner as MyInputDefinition;
use Flyokai\Generic\State;
use Flyokai\Generic\Tuner;
use Flyokai\SymfonyConsole\Input\InputOptionException;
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
     *
     * @throws InputOptionException
     */
    protected function tuneOptions(State $state): InputState
    {
        $inputRequired = [
            MyInputDefinition::WORKERS,
            MyInputDefinition::PID_FILE,
            MyInputDefinition::SHUTDOWN_TIMEOUT,
            MyInputDefinition::LOG_LEVEL,
            MyInputDefinition::FILE,
            MyInputDefinition::ADDRESS,
            MyInputDefinition::SOCKET,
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
        ];
        $state->getRequiredArgumentHandler()->handleArguments($requiredArguments);
        return $state;
    }
}
