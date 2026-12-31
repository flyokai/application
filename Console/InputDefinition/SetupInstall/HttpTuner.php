<?php

namespace Flyokai\Application\Console\InputDefinition\SetupInstall;

use Flyokai\ApplicationCore\Application\Config as AppConfig;
use Flyokai\Application\Application\ConfigPath;
use Flyokai\Application\Console\Helper\Validators;
use Flyokai\Generic\State;
use Flyokai\Generic\Tuner;
use Flyokai\SymfonyConsole\Input\Helper\CryptKeyValidator;
use Flyokai\SymfonyConsole\Input\Helper\UserValidator;
use Flyokai\SymfonyConsole\InputDefinition\DefinitionState;
use Flyokai\SymfonyConsole\InputDefinition\FileOption;
use Flyokai\SymfonyConsole\InputDefinition\RequiredOption;
use Symfony\Component\Console\Input\InputDefinition;
use Symfony\Component\Console\Input\InputOption;

/**
 * @implements Tuner<InputDefinition>
 */
class HttpTuner implements Tuner
{
    public const FORWARDED_HEADER_TYPE  = 'http-forwarded-header-type';
    public const TRUSTED_PROXIES  = 'http-trusted_proxies';
    public const SOCKET  = 'http-socket';
    public const ADDRESS  = 'http-address';
    public const SSL_CERT = 'ssl-cert';
    public const SSL_KEY  = 'ssl-key';
    public const SSL_PASS = 'ssl-pass';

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
            name: self::ADDRESS,
            shortcut: null,
            mode: InputOption::VALUE_OPTIONAL,
            description: 'Http default address',
            default: false,
            backupValue: $this->appConfig->get(ConfigPath::HTTP_ADDRESS),
            questionAmplifiers: [
                'input' => [
                    'validator' => fn (string|null $_) => Validators::validateInternetAddress($_, true)
                ],
            ]
        ));
        $inputDefinition->addOption(new RequiredOption(
            name: self::SOCKET,
            shortcut: null,
            mode: InputOption::VALUE_OPTIONAL,
            description: 'Http default unix socket address',
            default: false,
            backupValue: $this->appConfig->get(ConfigPath::HTTP_SOCKET),
            questionAmplifiers: [
                'input' => [
                    'validator' => fn (string|null $_) => Validators::validateUnixAddress($_, true)
                ],
            ]
        ));
        $inputDefinition->addOption(new RequiredOption(
            name: self::FORWARDED_HEADER_TYPE,
            shortcut: null,
            mode: InputOption::VALUE_OPTIONAL,
            description: 'Http forwarded header type',
            default: false,
            backupValue: $this->appConfig->get(ConfigPath::HTTP_FORWARDED_HEADER_TYPE),
            questionAmplifiers: [
                'input' => [
                    'validator' => fn (string|null $_) => Validators::validateForwardedHeaderType($_)
                ],
            ]
        ));
        $inputDefinition->addOption(new RequiredOption(
            name: self::TRUSTED_PROXIES,
            shortcut: null,
            mode: InputOption::VALUE_OPTIONAL,
            description: 'Http trusted proxies',
            default: false,
            backupValue: $this->appConfig->get(ConfigPath::HTTP_TRUSTED_PROXIES)
        ));
        $inputDefinition->addOption(new RequiredOption(
            name: self::SSL_PASS,
            shortcut: null,
            mode: InputOption::VALUE_OPTIONAL,
            description: 'SSL key passphrase',
            default: false,
            backupValue: $this->appConfig->get(ConfigPath::SSL_PASS),
            questionAmplifiers: [
                'input' => [
                    'hidden' => true,
                    'hiddenFallback' => true,
                    'validator' => UserValidator::validatePassword(...)
                ],
            ],
        ));
        $inputDefinition->addOption(new FileOption(
            name: self::SSL_CERT,
            shortcut: null,
            mode: InputOption::VALUE_OPTIONAL,
            description: 'SSL certificate file path',
            default: false,
            backupValue: $this->appConfig->get(ConfigPath::SSL_CERT),
            questionAmplifiers: [
                'input' => [
                    // Public certificate — skip the strict 600/640/660 mode check.
                    'validatorFactory' => CryptKeyValidator::createValidatorFactory(self::SSL_PASS, keyPermissionsCheck: false)
                ],
            ],
            shouldExist: true
        ));
        $inputDefinition->addOption(new FileOption(
            name: self::SSL_KEY,
            shortcut: null,
            mode: InputOption::VALUE_OPTIONAL,
            description: 'SSL key file path',
            default: false,
            backupValue: $this->appConfig->get(ConfigPath::SSL_KEY),
            questionAmplifiers: [
                'input' => [
                    // Private key — strict permissions enforced (default).
                    'validatorFactory' => CryptKeyValidator::createValidatorFactory(self::SSL_PASS)
                ],
            ],
            shouldExist: true
        ));
        return $state;
    }

}
