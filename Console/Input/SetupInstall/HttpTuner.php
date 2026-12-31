<?php

namespace Flyokai\Application\Console\Input\SetupInstall;

use Amp\Injector\Meta\ParameterAttribute\FactoryParameter;
use Flyokai\Application\Console\InputDefinition\SetupInstall\HttpTuner as MyInputDefinition;
use Flyokai\Generic\State;
use Flyokai\Generic\Tuner;
use Flyokai\SymfonyConsole\Input\Helper\FilesystemOptionHandler;
use Flyokai\SymfonyConsole\Input\InputState;
use Symfony\Component\Console\Input\InputInterface;

/**
 * @implements Tuner<InputInterface>
 */
class HttpTuner implements Tuner
{
    /**
     * @param \Closure(InputState): FilesystemOptionHandler $filesystemOptionHandlerFactory
     */
    public function __construct(
        #[FactoryParameter(FilesystemOptionHandler::class)] protected \Closure $filesystemOptionHandlerFactory
    )
    {
    }
    /**
     * @param InputState $state
     * @return InputState
     */
    public function tune(State $state): InputState
    {
        $inputRequired = [
            MyInputDefinition::ADDRESS,
            MyInputDefinition::SSL_PASS
        ];
        $state->getRequiredOptionHandler()->handleOptions($inputRequired);
        $filesystemOptionHandler = ($this->filesystemOptionHandlerFactory)($state);
        $files = [
            MyInputDefinition::SSL_CERT,
            MyInputDefinition::SSL_KEY
        ];
        $filesystemOptionHandler->handleFileOptions($files);
        return $state;
    }
}
