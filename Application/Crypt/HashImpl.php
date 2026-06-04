<?php

namespace Flyokai\Application\Application\Crypt;

use Random\RandomException;
use Flyokai\ApplicationCore\Application\Config as AppConfig;
use Flyokai\SymfonyConsole\Input\ValidationException as InputValidationException;

class HashImpl implements Hash
{
    public const DELIMITER = ':';
    public const KEY_MIN_LENGTH = 32;

    public function __construct(
        protected AppConfig $appConfig,
    )
    {
    }

    /**
     * @throws RandomException
     */
    public static function generateKey(): string
    {
        return \bin2hex(\random_bytes(self::KEY_MIN_LENGTH/2));
    }
    public static function validateKey(string|null $key): string
    {
        if (!preg_match('/^[^\s'.self::DELIMITER.']+$/', $key)) {
            throw new InputValidationException(sprintf(
                'Spaces and "%s" are not allowed in crypt key', self::DELIMITER
            ));
        }
        if (strlen($key) < self::KEY_MIN_LENGTH) {
            throw new InputValidationException('Crypt key must be at least 32 characters long');
        }
        return $key;
    }

    public static function minKeyLength(): int
    {
        return self::KEY_MIN_LENGTH;
    }

    /**
     * @param int<2,max> $salt
     *
     * @throws RandomException
     */
    public function hash(string $data, int $salt = 16): string
    {
        if ($salt < 2) {
            throw new \InvalidArgumentException('Crypt salt size must be >= 2');
        }
        $salt = bin2hex(random_bytes(intval($salt/2)));
        return $this->createHash($data, $salt);
    }

    /**
     * @throws RandomException
     */
    public function isHashValid(string $data, string $hash): bool
    {
        [,$salt] = explode(self::DELIMITER, $hash);
        $expected = $this->createHash($data, $salt);
        return hash_equals($expected, $hash);
    }

    protected function createHash(string $data, string $salt): string
    {
        return implode(
            self::DELIMITER,
            [
                hash('sha256', $salt.$data),
                $salt
            ]
        );
    }

}
