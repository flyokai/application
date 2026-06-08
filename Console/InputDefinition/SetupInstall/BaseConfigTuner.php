<?php

namespace Flyokai\Application\Console\InputDefinition\SetupInstall;

use Flyokai\Generic\State;
use Flyokai\Generic\Tuner;
use Flyokai\SymfonyConsole\Input\Helper\HttpUrlValidator;
use Flyokai\SymfonyConsole\InputDefinition\DefinitionState;
use Flyokai\SymfonyConsole\InputDefinition\RequiredOption;
use Symfony\Component\Console\Input\InputDefinition;
use Symfony\Component\Console\Input\InputOption;

/**
 * @implements Tuner<InputDefinition>
 */
class BaseConfigTuner implements Tuner
{
    public const BASE_URL = 'base-url';

    /**
     * @param DefinitionState $state
     * @return DefinitionState
     */
    public function tune(State $state): State
    {
        $inputDefinition = $state->get();
        $inputDefinition->addOption(new RequiredOption(
            name: self::BASE_URL,
            shortcut: null,
            mode: InputOption::VALUE_REQUIRED,
            description: 'Base Url',
            default: null,
            questionAmplifiers: [
                'input' => ['validator' => (new HttpUrlValidator(true))->validate(...)]
            ]
        ));
        return $state;
    }
}
