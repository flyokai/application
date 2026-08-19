<?php

namespace Flyokai\Application\Setup\Install\Init;

use Flyokai\ApplicationCore\Application\Config as AppConfig;
use Flyokai\ApplicationCore\Application\Config\ConfigPile as AppConfigPile;
use Flyokai\Application\Application\ConfigPath;
use Flyokai\Application\Console\InputDefinition\SetupInstall\BaseConfigTuner as BaseConfigDefinition;
use Flyokai\Application\Console\InputDefinition\SetupInstall\CryptTuner as CryptDefinition;
use Flyokai\Application\Console\InputDefinition\SetupInstall\DbConfigTuner as DbConfigDefinition;
use Flyokai\Application\Console\InputDefinition\SetupInstall\HttpTuner as HttpDefinition;
use Flyokai\ApplicationCore\Setup\AbstractStep;
use Flyokai\ApplicationCore\Setup\Context;

class InitConfig extends AbstractStep
{
    /**
     * @param AppConfigPile $appConfig
     */
    public function __construct(
        protected AppConfig $appConfig
    )
    {
    }

    protected function _execute(Context $context): void
    {
        $input = $context->getInput();

        $configInputOptions = [
            DbConfigDefinition::DB_PORT => ConfigPath::DB_PORT,
            DbConfigDefinition::DB_HOST => ConfigPath::DB_HOST,
            DbConfigDefinition::DB_USER => ConfigPath::DB_USER,
            DbConfigDefinition::DB_PASS => ConfigPath::DB_PASS,
            DbConfigDefinition::DB_NAME => ConfigPath::DB_NAME,
            DbConfigDefinition::DB_POOL_SIZE => ConfigPath::DB_POOL_SIZE,
            DbConfigDefinition::DB_WORKER_LIMIT => ConfigPath::DB_WORKER_LIMIT,
            BaseConfigDefinition::BASE_URL => ConfigPath::BASE_URL,
            CryptDefinition::CRYPT_KEY => ConfigPath::CRYPT_KEY,
            HttpDefinition::ADDRESS => ConfigPath::HTTP_ADDRESS,
            HttpDefinition::SOCKET => ConfigPath::HTTP_SOCKET,
            HttpDefinition::FORWARDED_HEADER_TYPE => ConfigPath::HTTP_FORWARDED_HEADER_TYPE,
            HttpDefinition::TRUSTED_PROXIES => ConfigPath::HTTP_TRUSTED_PROXIES,
            HttpDefinition::SSL_PASS => ConfigPath::SSL_PASS,
            HttpDefinition::SSL_KEY => ConfigPath::SSL_KEY,
            HttpDefinition::SSL_CERT => ConfigPath::SSL_CERT,
        ];

        foreach ($configInputOptions as $optionName => $cfgPath) {
            $this->appConfig->set($cfgPath, (string)$input->getOption($optionName));
        }

        // If neither --http-address nor --http-socket was provided, derive the
        // listen address from --base-url. Without this, the cluster workers fail
        // with "ServerBuilder: missing required parameter 'addressList'".
        $httpAddress = (string)$this->appConfig->get(ConfigPath::HTTP_ADDRESS);
        $httpSocket  = (string)$this->appConfig->get(ConfigPath::HTTP_SOCKET);
        $baseUrl     = (string)$this->appConfig->get(ConfigPath::BASE_URL);
        if ($httpAddress === '' && $httpSocket === '' && $baseUrl !== '') {
            $derived = self::deriveListenAddress($baseUrl);
            if ($derived !== null) {
                $this->appConfig->set(ConfigPath::HTTP_ADDRESS, $derived);
            }
        }
    }

    /**
     * Turn a base-url like "http://localhost:8080" into a listen address
     * like "0.0.0.0:8080". Hostnames that resolve to localhost are normalised
     * to 0.0.0.0 so the server is reachable from outside.
     */
    private static function deriveListenAddress(string $baseUrl): ?string
    {
        $parts = parse_url($baseUrl);
        if ($parts === false || empty($parts['host'])) {
            return null;
        }
        $host = $parts['host'];
        $listenHost = ($host === 'localhost' || $host === '127.0.0.1' || $host === '::1') ? '0.0.0.0' : $host;
        $scheme = strtolower($parts['scheme'] ?? 'http');
        $port = (int)($parts['port'] ?? ($scheme === 'https' ? 443 : 80));
        return $listenHost . ':' . $port;
    }
}
