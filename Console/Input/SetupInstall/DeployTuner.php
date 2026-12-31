<?php

namespace Flyokai\Application\Console\Input\SetupInstall;

use Amp\Injector\Meta\ParameterAttribute\FactoryParameter;
use Flyokai\Application\Console\InputDefinition\SetupInstall\DeployTuner as MyInputDefinition;
use Flyokai\Generic\State;
use Flyokai\Generic\Tuner;
use Flyokai\SymfonyConsole\Input\Helper\FilesystemOptionHandler;
use Flyokai\SymfonyConsole\Input\InputState;
use Symfony\Component\Console\Input\InputInterface;

/**
 * @implements Tuner<InputInterface>
 */
class DeployTuner implements Tuner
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
        $filesystemOptionHandler = ($this->filesystemOptionHandlerFactory)($state);

        $directories = [
            MyInputDefinition::ROOT_DIR,
            MyInputDefinition::BIN_DIR,
            MyInputDefinition::STORAGE_DIR,
            MyInputDefinition::VAR_DIR,
            MyInputDefinition::TMP_DIR,
        ];

        $filesystemOptionHandler->handleDirectoryOptions($directories);

        $files = [
            MyInputDefinition::CONFIG_FILE,
            MyInputDefinition::BOOTSTRAP_FILE,
            MyInputDefinition::CLUSTER_WORKER_FILE,
            MyInputDefinition::SETUP_FILE,
            MyInputDefinition::CONSOLE_FILE,
            MyInputDefinition::CLUSTER_FILE,
        ];

        $filesystemOptionHandler->handleFileOptions($files);

        $this->defineConstants($state);

        return $state;
    }

    protected function defineConstants(State $state): void
    {
        $constToOption = [
            MyInputDefinition::CONST_BOOTSTRAP => MyInputDefinition::BOOTSTRAP_FILE,
            MyInputDefinition::CONST_CLUSTER_WORKER => MyInputDefinition::CLUSTER_WORKER_FILE,
            MyInputDefinition::CONST_STORAGE_DIR => MyInputDefinition::STORAGE_DIR,
            MyInputDefinition::CONST_VAR_DIR => MyInputDefinition::VAR_DIR,
            MyInputDefinition::CONST_TMP_DIR => MyInputDefinition::TMP_DIR,
            MyInputDefinition::CONST_CONFIG_FILE => MyInputDefinition::CONFIG_FILE,
        ];

        foreach ($constToOption as $constName=>$optionName) {
            if (!\defined($constName)) {
                define($constName, $state->input->getOption($optionName));
            }
        }
    }
}
