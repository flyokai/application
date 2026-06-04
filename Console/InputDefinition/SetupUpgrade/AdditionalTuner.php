<?php

namespace Flyokai\Application\Console\InputDefinition\SetupUpgrade;

use Flyokai\Generic\State;
use Flyokai\Generic\Tuner;
use Flyokai\SymfonyConsole\InputDefinition\DefinitionState;
use Symfony\Component\Console\Input\InputDefinition;

/**
 * @implements Tuner<InputDefinition>
 */
class AdditionalTuner implements Tuner
{
    /**
     * @param DefinitionState $state
     * @return DefinitionState
     */
    public function tune(State $state): State
    {
        return $state;
    }
}
