<?php

namespace Flyokai\Application\Console\Input\SetupInstall;

use Flyokai\Application\Console\InputDefinition\SetupInstall\DbConfigTuner as MyInputDefinition;
use Flyokai\Generic\State;
use Flyokai\Generic\Tuner;
use Flyokai\SymfonyConsole\Input\InputState;
use Symfony\Component\Console\Input\InputInterface;

/**
 * @implements Tuner<InputInterface>
 */
class DbConfigTuner implements Tuner
{
    /**
     * @param InputState $state
     * @return InputState
     */
    public function tune(State $state): InputState
    {
        $inputRequired = [
            MyInputDefinition::DB_USER,
            MyInputDefinition::DB_NAME,
            MyInputDefinition::DB_PASS
        ];

        $state->getRequiredOptionHandler()->handleOptions($inputRequired);

        return $state;
    }
}
