<?php

namespace Flyokai\Application\Application\Crypt;

interface Hash
{
    public static function minKeyLength(): int;
    public static function generateKey(): string;
    public static function validateKey(string|null $key): string;
    public function hash(string $data, int $salt = 16): string;
    public function isHashValid(string $data, string $hash): bool;
}
