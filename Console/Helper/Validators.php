<?php

namespace Flyokai\Application\Console\Helper;

use Amp\Socket\InternetAddress;
use Amp\Socket\SocketAddressType;
use Amp\Socket\SocketException;
use Flyokai\SymfonyConsole\Input\Helper\Assertions;
use Flyokai\SymfonyConsole\Input\ValidationException;
use function Flyokai\Application\createForwardedHeaderType;

class Validators
{
    public static function validatePositiveInt(string|null $value, ?string $name=null): string
    {
        Assertions::assertPositiveInt($value, $name);
        return $value;
    }

    public static function validatePositiveFloat(string|null $value, ?string $name=null): string
    {
        Assertions::assertPositiveFloat($value, $name);
        return $value;
    }

    public static function validateForwardedHeaderType(string|null $value): string
    {
        return createForwardedHeaderType($value)->getHeaderName();
    }

    public static function validateInternetAddress(string|null $socketAddress, bool $multiple = false): string
    {
        return self::validateSocketAddress($socketAddress, SocketAddressType::Internet, $multiple);
    }
    public static function validateUnixAddress(string|null $socketAddress, bool $multiple = false): string
    {
        return self::validateSocketAddress($socketAddress, SocketAddressType::Unix, $multiple);
    }
    public static function validateSocketAddress(
        string|null $socketAddress,
        SocketAddressType $addressType,
        bool $multiple = false
    ): string
    {
        Assertions::assertNotNull($socketAddress);
        if ($multiple) {
            $socketAddressList = array_filter(explode(',', $socketAddress));
        } else {
            $socketAddressList = [$socketAddress];
        }
        $fromString = match ($addressType) {
            SocketAddressType::Internet => InternetAddress::fromString(...),
            SocketAddressType::Unix => fn (string $_): string => $_,
        };
        try {
            foreach ($socketAddressList as $socketAddress) {
                $fromString($socketAddress);
            }
        } catch (SocketException $e) {
            throw new ValidationException($e->getMessage());
        }
        return implode(',', $socketAddressList);
    }
}
