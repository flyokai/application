<?php

namespace Flyokai\Application\Console\Input\SetupInstall;

use Flyokai\Application\Console\InputDefinition\SetupInstall\BaseConfigTuner as MyInputDefinition;
use Flyokai\Generic\State;
use Flyokai\Generic\Tuner;
use Flyokai\SymfonyConsole\Input\InputState;
use Symfony\Component\Console\Input\InputInterface;

/**
 * @implements Tuner<InputInterface>
 */
class BaseConfigTuner implements Tuner
{
    /**
     * @param InputState $state
     * @return InputState
     */
    public function tune(State $state): InputState
    {
        $inputRequired = [
            MyInputDefinition::BASE_URL,
        ];

        $state->getRequiredOptionHandler()->handleOptions($inputRequired);

        return $state;
    }
}
