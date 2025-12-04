<?php

namespace Flyokai\Application\Dto\Acl;

trait RoleTrait
{
    use \Flyokai\DataMate\Helper\DtoTrait {
        tuneDbRow as protected traitTuneDbArray;
    }
    use \Flyokai\DataMate\Helper\HasId;
    use \Flyokai\DataMate\Helper\HasAltId;

    public static function tuneDbRow(array $dbRow): array
    {
        $dbRow = self::traitTuneDbArray($dbRow);
        if (isset($dbRow['resources'])) {
            $dbRow['resources'] = json_decode($dbRow['resources'], associative: true, flags: JSON_THROW_ON_ERROR);
        }
        return $dbRow;
    }

    private static string $type = 'acl:role';
    private static string $idKey = 'role_id';

    protected static ?array $altIdKeys=null;
    public static function altIdKeys(): array
    {
        return self::$altIdKeys ??= self::prepareAltIdKeys(['name']);
    }
}
