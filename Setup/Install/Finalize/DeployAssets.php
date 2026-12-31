<?php

namespace Flyokai\Application\Setup\Install\Finalize;

use Flyokai\ApplicationCore\Application\Config as AppConfig;
use Flyokai\ApplicationCore\Application\Config\ConfigPile as AppConfigPile;
use Flyokai\Application\Console\InputDefinition\SetupInstall\DeployTuner;
use Flyokai\ApplicationCore\Setup\AbstractStep;
use Flyokai\ApplicationCore\Setup\Context;

class DeployAssets extends AbstractStep
{
    /**
     * @param AppConfigPile $appConfig
     */
    public function __construct(
        protected AppConfig $appConfig
    )
    {
    }
    protected function getConstant(string $const): string
    {
        return \defined($const) ? constant($const) : throw new \RuntimeException('Unknown const: ' . $const);
    }
    protected function _execute(Context $context): void
    {
        $input = $context->getInput();

        $bootstrapScript = (string)file_get_contents(FLYOK_BIN_DIR.'/../script/flyok-bootstrap.deploy');
        $clusterWorkerScript = (string)file_get_contents(FLYOK_BIN_DIR.'/../script/cluster-worker.deploy');
        $consoleScript = (string)file_get_contents(FLYOK_BIN_DIR.'/../script/flyok-console.deploy');

        $replace = [];
        foreach (DeployTuner::constants() as $constName) {
            $replace[sprintf('$$%s$$', $constName)] = $this->getConstant($constName);
        }
        $consoleScript = str_replace(array_keys($replace), array_values($replace), $consoleScript);
        $bootstrapScript = str_replace(array_keys($replace), array_values($replace), $bootstrapScript);
        $clusterWorkerScript = str_replace(array_keys($replace), array_values($replace), $clusterWorkerScript);

        $clusterScript = $setupScript = $consoleScript;

        $consoleReplace = [
            '$$FLYOK_APP_TYPE$$' => 'cli',
            '$$FLYOK_APP_NAME$$' => 'flyok-console',
            '$$FLYOK_COMMAND_LOADER$$' => 'cli:command:loader',
            '$$FLYOK_CONSOLE_APP$$' => 'cli:app',
        ];
        $consoleScript = str_replace(array_keys($consoleReplace), array_values($consoleReplace), $consoleScript);

        $clusterReplace = [
            '$$FLYOK_APP_TYPE$$' => 'cluster',
            '$$FLYOK_APP_NAME$$' => 'flyok-cluster',
            '$$FLYOK_COMMAND_LOADER$$' => 'cluster:command:loader',
            '$$FLYOK_CONSOLE_APP$$' => 'cluster:app',
        ];
        $clusterScript = str_replace(array_keys($clusterReplace), array_values($clusterReplace), $clusterScript);

        $setupReplace = [
            '$$FLYOK_APP_TYPE$$' => 'setup',
            '$$FLYOK_APP_NAME$$' => 'flyok-setup',
            '$$FLYOK_COMMAND_LOADER$$' => 'setup:command:loader',
            '$$FLYOK_CONSOLE_APP$$' => 'setup:app',
        ];
        $setupScript = str_replace(array_keys($setupReplace), array_values($setupReplace), $setupScript);

        file_put_contents($input->getOption(DeployTuner::BOOTSTRAP_FILE), $bootstrapScript);
        file_put_contents($input->getOption(DeployTuner::CLUSTER_WORKER_FILE), $clusterWorkerScript);
        file_put_contents($input->getOption(DeployTuner::SETUP_FILE), $setupScript);
        file_put_contents($input->getOption(DeployTuner::CONSOLE_FILE), $consoleScript);
        file_put_contents($input->getOption(DeployTuner::CLUSTER_FILE), $clusterScript);

        \Laminas\Config\Factory::toFile($input->getOption(DeployTuner::CONFIG_FILE), $this->appConfig->local);
    }
}
