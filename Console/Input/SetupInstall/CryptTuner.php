<?php

namespace Flyokai\Application\Console\Input\SetupInstall;

use Flyokai\Application\Application\Crypt\HashImpl;
use Flyokai\Application\Console\InputDefinition\SetupInstall\CryptTuner as MyInputDefinition;
use Flyokai\Generic\State;
use Flyokai\Generic\Tuner;
use Flyokai\SymfonyConsole\Input\InputState;
use Flyokai\SymfonyConsole\Input\QuestionFactory;
use Flyokai\SymfonyConsole\InputDefinition\RequiredOption;
use Symfony\Component\Console\Input\InputInterface;

/**
 * @implements Tuner<InputInterface>
 */
class CryptTuner implements Tuner
{
    /**
     * @param InputState $state
     * @return InputState
     */
    public function tune(State $state): InputState
    {
        $inputRequired = [
        ];
        $state->getRequiredOptionHandler()->handleOptions($inputRequired);
        $this->handleCryptKey($state);
        return $state;
    }

    /**
     * @param InputState $state
     * @return InputState
     */
    public function handleCryptKey(State $state): void
    {
        $requiredOptionHandler = $state->getRequiredOptionHandler();
        /** @var RequiredOption $option */
        $option = $state->inputDefinition->getOption(MyInputDefinition::CRYPT_KEY);
        $value = $state->input->getOption(MyInputDefinition::CRYPT_KEY);
        if ($value === null) {
            $requiredOptionHandler->handleRequiredOption($option);
        } elseif ($value === false) {
            $confirm = true;
            if ($state->input->isInteractive()) {
                $confirm = false;
                $confirmationAmplifiers = $option->getQuestionAmplifier('confirmation');
                if ($option->getBackupValue($state->input)) {
                    $confirm = $state->question->ask($state->input, $state->output, QuestionFactory::confirmation(
                        sprintf('Use existing value for "%s"?', $option->getDescription()),
                        amplifiers: $confirmationAmplifiers
                    ));
                }
                if (!$confirm) {
                    $option->setBackupValue(null);
                    $confirm = $state->question->ask($state->input, $state->output, QuestionFactory::confirmation(
                        sprintf('Autogenerate value for "%s"?', $option->getDescription()),
                        amplifiers: $confirmationAmplifiers
                    ));
                }
            }
            if (!$confirm) {
                $requiredOptionHandler->handleRequiredOption($option);
            }
        }
        if (!$value) {
            $state->input->setOption(
                MyInputDefinition::CRYPT_KEY,
                $option->getBackupValue($state->input) ?? HashImpl::generateKey()
            );
        }
    }
}
