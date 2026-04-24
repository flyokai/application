<?php

namespace Flyokai\Application\Console\InputDefinition\SetupInstall;

use Flyokai\Generic\State;
use Flyokai\Generic\Tuner;
use Flyokai\SymfonyConsole\InputDefinition\DefinitionState;
use Flyokai\SymfonyConsole\InputDefinition\RequiredOption;
use Symfony\Component\Console\Input\InputDefinition;
use Symfony\Component\Console\Input\InputOption;

/**
 * @implements Tuner<InputDefinition>
 */
class DbConfigTuner implements Tuner
{
    public const DB_HOST = 'db-host';
    public const DB_PORT = 'db-port';
    public const DB_USER = 'db-user';
    public const DB_PASS = 'db-pass';
    public const DB_NAME = 'db-name';
    public const DB_POOL_SIZE = 'db-pool-size';
    public const DB_WORKER_LIMIT = 'db-worker-limit';

    /**
     * @param DefinitionState $state
     * @return DefinitionState
     */
    public function tune(State $state): State
    {
        $inputDefinition = $state->get();
        $inputDefinition->addOption(new RequiredOption(
            name: self::DB_HOST,
            shortcut: null,
            mode: InputOption::VALUE_REQUIRED,
            description: 'Database server hostname',
            default: 'localhost'
        ));
        $inputDefinition->addOption(new RequiredOption(
            name: self::DB_PORT,
            shortcut: null,
            mode: InputOption::VALUE_REQUIRED,
            description: 'Database server port',
            default: \Amp\Mysql\MysqlConfig::DEFAULT_PORT
        ));
        $inputDefinition->addOption(new RequiredOption(
            name: self::DB_USER,
            shortcut: null,
            mode: InputOption::VALUE_REQUIRED,
            description: 'Database server username',
            default: null
        ));
        $inputDefinition->addOption(new RequiredOption(
            name: self::DB_NAME,
            shortcut: null,
            mode: InputOption::VALUE_REQUIRED,
            description: 'Database name',
            default: null
        ));
        // TODO: hidden doesn't work?
        $inputDefinition->addOption(new RequiredOption(
            name: self::DB_PASS,
            shortcut: null,
            mode: InputOption::VALUE_OPTIONAL,
            description: 'Database server password',
            default: false,
            questionAmplifiers: [
                'input' => ['hidden' => true, 'hiddenFallback' => true],
            ],
        ));
        $inputDefinition->addOption(new RequiredOption(
            name: self::DB_POOL_SIZE,
            shortcut: null,
            mode: InputOption::VALUE_REQUIRED,
            description: 'Database connection pool size',
            default: \Flyokai\Application\DB\DefaultConfig::DEFAULT_POOL_SIZE
        ));
        $inputDefinition->addOption(new RequiredOption(
            name: self::DB_WORKER_LIMIT,
            shortcut: null,
            mode: InputOption::VALUE_REQUIRED,
            description: 'Database worker pool limit (for async PDO adapter)',
            default: \Flyokai\LaminasDbDriverAsync\AsyncPdo\PdoWorkerPool::DEFAULT_WORKER_LIMIT
        ));
        /*$inputDefinition->addOption(new RequiredOption(
            name: '',
            shortcut: null,
            mode: InputOption::VALUE_NONE,
            description: '',
            default: null
        ));*/
        return $state;
    }
}
