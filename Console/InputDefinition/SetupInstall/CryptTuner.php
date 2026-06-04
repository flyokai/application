<?php

namespace Flyokai\Application\Console\InputDefinition\SetupInstall;

use Flyokai\ApplicationCore\Application\Config as AppConfig;
use Flyokai\Application\Application\ConfigPath;
use Flyokai\Application\Application\Crypt\HashImpl;
use Flyokai\Generic\State;
use Flyokai\Generic\Tuner;
use Flyokai\SymfonyConsole\InputDefinition\DefinitionState;
use Flyokai\SymfonyConsole\InputDefinition\RequiredOption;
use Symfony\Component\Console\Input\InputDefinition;
use Symfony\Component\Console\Input\InputOption;

/**
 * @implements Tuner<InputDefinition>
 */
class CryptTuner implements Tuner
{
    public const CRYPT_KEY = 'crypt-key';

    public function __construct(
        protected AppConfig $appConfig,
    )
    {
    }

    /**
     * @param DefinitionState $state
     * @return DefinitionState
     */
    public function tune(State $state): State
    {
        $inputDefinition = $state->get();
        $inputDefinition->addOption(new RequiredOption(
            name: self::CRYPT_KEY,
            shortcut: null,
            mode: InputOption::VALUE_OPTIONAL,
            description: 'Crypt Key',
            default: false,
            backupValue: $this->appConfig->get(ConfigPath::CRYPT_KEY),
            questionAmplifiers: [
                'input' => ['validator' => HashImpl::validateKey(...)],
            ]
        ));
        return $state;
    }
}
