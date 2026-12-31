<?php

namespace Flyokai\Application\Console\InputDefinition\SetupInstall;

use Flyokai\Generic\State;
use Flyokai\Generic\Tuner;
use Flyokai\SymfonyConsole\InputDefinition\DefinitionState;
use Flyokai\SymfonyConsole\InputDefinition\DirectoryOption;
use Flyokai\SymfonyConsole\InputDefinition\FileOption;
use Symfony\Component\Console\Input\InputDefinition;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;

/**
 * @implements Tuner<InputDefinition>
 */
class DeployTuner implements Tuner
{
    public const ROOT_DIR = 'root-dir';
    public const BIN_DIR = 'bin-dir';
    public const STORAGE_DIR = 'storage-dir';
    public const VAR_DIR = 'var-dir';
    public const TMP_DIR = 'tmp-dir';
    public const CONFIG_FILE = 'config-file';
    public const SETUP_FILE = 'setup-file';
    public const CONSOLE_FILE = 'console-file';
    public const CLUSTER_FILE = 'cluster-file';
    public const BOOTSTRAP_FILE = 'bootstrap-file';
    public const CLUSTER_WORKER_FILE = 'cluster-worker-file';

    public const CONST_BP = 'BP';
    public const CONST_ROOT_DIR = 'FLYOK_BP';
    public const CONST_BIN_DIR = 'FLYOK_BIN_DIR';
    public const CONST_CLUSTER_WORKER = 'FLYOK_CLUSTER_WORKER';
    public const CONST_BOOTSTRAP = 'FLYOK_BOOTSTRAP';
    public const CONST_STORAGE_DIR = 'FLYOK_STORAGE_DIR';
    public const CONST_VAR_DIR = 'FLYOK_VAR_DIR';
    public const CONST_TMP_DIR = 'FLYOK_TMP_DIR';
    public const CONST_VENDOR_PATH = 'FLYOK_VENDOR_PATH';
    public const CONST_AUTOLOAD_PATH = 'FLYOK_AUTOLOAD_PATH';
    public const CONST_CONFIG_FILE = 'FLYOK_CONFIG_FILE';

    public static function constants(): array
    {
        return [
            self::CONST_BP,
            self::CONST_ROOT_DIR,
            self::CONST_BIN_DIR,
            self::CONST_BOOTSTRAP,
            self::CONST_CLUSTER_WORKER,
            self::CONST_STORAGE_DIR,
            self::CONST_VAR_DIR,
            self::CONST_TMP_DIR,
            self::CONST_VENDOR_PATH,
            self::CONST_AUTOLOAD_PATH,
            self::CONST_CONFIG_FILE,
        ];
    }

    /**
     * @param DefinitionState $state
     * @return DefinitionState
     */
    public function tune(State $state): State
    {
        $inputDefinition = $state->get();
        $inputDefinition->addOption(new DirectoryOption(
            name: self::ROOT_DIR,
            shortcut: null,
            mode: InputOption::VALUE_REQUIRED,
            description: 'Project root directory',
            default: false,
            backupValue: $this->getConstant(self::CONST_ROOT_DIR),
            isWritable: false
        ));
        $inputDefinition->addOption(new DirectoryOption(
            name: self::BIN_DIR,
            shortcut: null,
            mode: InputOption::VALUE_REQUIRED,
            description: 'CLI files target directory',
            default: false,
            backupValue: $this->getConstant(self::CONST_ROOT_DIR).'/bin'
        ));
        $inputDefinition->addOption(new DirectoryOption(
            name: self::STORAGE_DIR,
            shortcut: null,
            mode: InputOption::VALUE_REQUIRED,
            description: 'Storage directory',
            default: false,
            backupValue: $this->getConstant(self::CONST_ROOT_DIR).'/storage',
        ));
        $inputDefinition->addOption(new DirectoryOption(
            name: self::VAR_DIR,
            shortcut: null,
            mode: InputOption::VALUE_REQUIRED,
            description: 'Var directory',
            default: false,
            backupValue: $this->getConstant(self::CONST_ROOT_DIR).'/storage/var'
        ));
        $inputDefinition->addOption(new DirectoryOption(
            name: self::TMP_DIR,
            shortcut: null,
            mode: InputOption::VALUE_REQUIRED,
            description: 'Tmp directory',
            default: false,
            backupValue: $this->getConstant(self::CONST_ROOT_DIR).'/storage/tmp'
        ));
        $inputDefinition->addOption(new FileOption(
            name: self::CONFIG_FILE,
            shortcut: null,
            mode: InputOption::VALUE_REQUIRED,
            description: 'Configuration file',
            default: false,
            backupValue: fn (InputInterface $input) => $input->getOption(self::STORAGE_DIR).'/flyok.config.json',
            replaceExisting: true,
        ));
        $inputDefinition->addOption(new FileOption(
            name: self::BOOTSTRAP_FILE,
            shortcut: null,
            mode: InputOption::VALUE_REQUIRED,
            description: 'Bootstrap file',
            default: false,
            backupValue: fn (InputInterface $input) => $input->getOption(self::STORAGE_DIR).'/flyok-bootstrap.php',
            replaceExisting: true,
        ));
        $inputDefinition->addOption(new FileOption(
            name: self::CLUSTER_WORKER_FILE,
            shortcut: null,
            mode: InputOption::VALUE_REQUIRED,
            description: 'Cluster worker file',
            default: false,
            backupValue: fn (InputInterface $input) => $input->getOption(self::STORAGE_DIR).'/cluster-worker.php',
            replaceExisting: true,
        ));
        $inputDefinition->addOption(new FileOption(
            name: self::SETUP_FILE,
            shortcut: null,
            mode: InputOption::VALUE_REQUIRED,
            description: 'Setup CLI file',
            default: false,
            backupValue: fn (InputInterface $input) => $input->getOption(self::BIN_DIR).'/flyok-setup',
            replaceExisting: true,
        ));
        $inputDefinition->addOption(new FileOption(
            name: self::CONSOLE_FILE,
            shortcut: null,
            mode: InputOption::VALUE_REQUIRED,
            description: 'Console  CLI file',
            default: false,
            backupValue: fn (InputInterface $input) => $input->getOption(self::BIN_DIR).'/flyok-console',
            replaceExisting: true,
        ));
        $inputDefinition->addOption(new FileOption(
            name: self::CLUSTER_FILE,
            shortcut: null,
            mode: InputOption::VALUE_REQUIRED,
            description: 'Cluster  CLI file',
            default: false,
            backupValue: fn (InputInterface $input) => $input->getOption(self::BIN_DIR).'/flyok-cluster',
            replaceExisting: true,
        ));
        return $state;
    }

    protected function getConstant(string $const): string
    {
        return \defined($const) ? constant($const) : throw new \RuntimeException('Unknown const: ' . $const);
    }
}
