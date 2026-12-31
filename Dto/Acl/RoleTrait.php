<?php

namespace Flyokai\Application\Dto\Acl;

trait RoleTrait
{
    use \Flyokai\DataMate\Helper\DtoTrait;
    use \Flyokai\DataMate\Helper\HasId;
    use \Flyokai\DataMate\Helper\HasAltId;

    private static string $type = 'acl:role';
    private static string $idKey = 'role_id';

    protected static ?array $altIdKeys=null;
    public static function altIdKeys(): array
    {
        return self::$altIdKeys ??= self::prepareAltIdKeys(['name']);
    }
}
