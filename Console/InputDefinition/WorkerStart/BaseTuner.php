<?php

namespace Flyokai\Application\Console\InputDefinition\WorkerStart;

use Flyokai\ApplicationCore\Application\Config as AppConfig;
use Flyokai\Application\Application\ConfigPath;
use Flyokai\Application\Misc\LogLevel;
use Flyokai\Generic\State;
use Flyokai\Generic\Tuner;
use Flyokai\SymfonyConsole\InputDefinition\DefinitionState;
use Symfony\Component\Console\Input\InputDefinition;
use Symfony\Component\Console\Input\InputOption;

/**
 * @implements Tuner<InputDefinition>
 */
class BaseTuner implements Tuner
{
    public const LOG_LEVEL = 'log';
    public const MAX_WORKERS = 'max-workers';
    public const START_WORKERS = 'start-workers';
    public const DB_FIRST_LIMIT = 'db-first-limit';
    public const ADDRESS = 'address';
    public const SOCKET = 'socket';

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
        $inputDefinition->addOption(new InputOption(
            name: self::LOG_LEVEL,
            shortcut: 'l',
            mode: InputOption::VALUE_REQUIRED,
            description: 'Minimum log output level',
            default: LogLevel::DEBUG->value,
        ));
        $inputDefinition->addOption(new InputOption(
            name: self::MAX_WORKERS,
            shortcut: 'w',
            mode: InputOption::VALUE_REQUIRED,
            description: 'Max number of workers',
            default: 4,
        ));
        $inputDefinition->addOption(new InputOption(
            name: self::START_WORKERS,
            shortcut: 's',
            mode: InputOption::VALUE_REQUIRED,
            description: 'Number of workers to start',
            default: 2
        ));
        $inputDefinition->addOption(new InputOption(
            name: self::DB_FIRST_LIMIT,
            shortcut: 'm',
            mode: InputOption::VALUE_REQUIRED,
            description: 'First level connection pool limit',
            default: 0
        ));
        $inputDefinition->addOption(new InputOption(
            name: self::ADDRESS,
            shortcut: 'a',
            mode: InputOption::VALUE_REQUIRED,
            description: 'Http address',
            default: $this->appConfig->get(ConfigPath::HTTP_ADDRESS),
        ));
        $inputDefinition->addOption(new InputOption(
            name: self::SOCKET,
            shortcut: 'u',
            mode: InputOption::VALUE_REQUIRED,
            description: 'Http unix socket address',
            default: $this->appConfig->get(ConfigPath::HTTP_SOCKET),
        ));
        return $state;
    }
}
