<?php

namespace Flyokai\Application\Console\InputDefinition\ClusterRestart;

use Flyokai\Generic\State;
use Flyokai\Generic\Tuner;
use Flyokai\SymfonyConsole\InputDefinition\DefinitionState;
use Flyokai\SymfonyConsole\InputDefinition\FileOption;
use Symfony\Component\Console\Input\InputDefinition;
use Symfony\Component\Console\Input\InputOption;

/**
 * @implements Tuner<InputDefinition>
 */
class BaseTuner implements Tuner
{
    public const PID_FILE = 'pid-file';
    /**
     * @param DefinitionState $state
     * @return DefinitionState
     */
    public function tune(State $state): State
    {
        $inputDefinition = $state->get();
        $inputDefinition->addOption(new FileOption(
            name: self::PID_FILE,
            shortcut: 'p',
            mode: InputOption::VALUE_REQUIRED,
            description: 'File which holds cluster PID',
            default: false,
        ));
        return $state;
    }
}
