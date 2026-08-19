<?php

namespace Flyokai\Application\Console\InputDefinition\ClusterStart;

use Flyokai\ApplicationCore\Application\Config as AppConfig;
use Flyokai\Application\Application\ConfigPath;
use Flyokai\Application\Console\Helper\Validators;
use Flyokai\Application\Misc\LogLevel;
use Flyokai\Generic\State;
use Flyokai\Generic\Tuner;
use Flyokai\SymfonyConsole\InputDefinition\DefinitionState;
use Flyokai\SymfonyConsole\InputDefinition\FileOption;
use Flyokai\SymfonyConsole\InputDefinition\RequiredOption;
use Symfony\Component\Console\Input\InputDefinition;
use Symfony\Component\Console\Input\InputOption;
use function Amp\Cluster\countCpuCores;

/**
 * @implements Tuner<InputDefinition>
 */
class BaseTuner implements Tuner
{
    public const NAME = 'name';
    public const PID_FILE = 'pid-file';
    public const WORKERS = 'workers';
    public const LOG_LEVEL = 'log';
    public const FILE = 'file';
    public const SHUTDOWN_TIMEOUT = 'shutdown-timeout';
    public const ADDRESS = 'http-address';
    public const SOCKET = 'http-socket';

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
            name: self::NAME,
            shortcut: null,
            mode: InputOption::VALUE_REQUIRED,
            description: 'Cluster process name',
            default: false,
        ));
        $inputDefinition->addOption(new FileOption(
            name: self::PID_FILE,
            shortcut: 'p',
            mode: InputOption::VALUE_OPTIONAL,
            description: 'File which holds cluster PID',
            default: false,
            isWritable: true
        ));
        $inputDefinition->addOption(new FileOption(
            name: self::FILE,
            shortcut: 'f',
            mode: InputOption::VALUE_OPTIONAL,
            description: 'Log file path',
            default: false,
            backupValue: 'STDOUT',
            isWritable: true
        ));
        $inputDefinition->addOption(new RequiredOption(
            name: self::WORKERS,
            shortcut: 'w',
            mode: InputOption::VALUE_OPTIONAL,
            description: 'Cluster worker count',
            default: countCpuCores(),
            questionAmplifiers: [
                'input' => [
                    'validator' => fn ($_) => Validators::validatePositiveInt($_, self::WORKERS)
                ],
            ],
        ));
        $inputDefinition->addOption(new RequiredOption(
            name: self::LOG_LEVEL,
            shortcut: 'l',
            mode: InputOption::VALUE_OPTIONAL,
            description: 'Minimum log level',
            default: LogLevel::DEBUG->value,
            questionAmplifiers: [
                'input' => [
                    'validator' => LogLevel::validate(...)
                ],
            ],
        ));
        $inputDefinition->addOption(new RequiredOption(
            name: self::SHUTDOWN_TIMEOUT,
            shortcut: 't',
            mode: InputOption::VALUE_OPTIONAL,
            description: 'Shutdown timeout in seconds',
            default: 1,
            questionAmplifiers: [
                'input' => [
                    'validator' => fn ($_) => Validators::validatePositiveFloat($_, self::SHUTDOWN_TIMEOUT)
                ],
            ],
        ));
        $inputDefinition->addOption(new RequiredOption(
            name: self::ADDRESS,
            shortcut: 'a',
            mode: InputOption::VALUE_OPTIONAL,
            description: 'Http address',
            default: false,
            backupValue: $this->appConfig->get(ConfigPath::HTTP_ADDRESS),
            questionAmplifiers: [
                'input' => [
                    'validator' => fn (string|null $_) => Validators::validateInternetAddress($_, true)
                ],
            ],
        ));
        $inputDefinition->addOption(new RequiredOption(
            name: self::SOCKET,
            shortcut: 'u',
            mode: InputOption::VALUE_OPTIONAL,
            description: 'Http unix socket address',
            default: false,
            backupValue: $this->appConfig->get(ConfigPath::HTTP_SOCKET),
            questionAmplifiers: [
                'input' => [
                    'validator' => fn (string|null $_) => Validators::validateUnixAddress($_, true)
                ],
            ],
        ));
        return $state;
    }
}
