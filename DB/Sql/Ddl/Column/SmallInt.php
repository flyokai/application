<?php

namespace Flyokai\Application\DB\Sql\Ddl\Column;

use Laminas\Db\Sql\Ddl\Column\Integer;

class SmallInt extends Integer
{
    /** @var string */
    protected $type = 'SMALLINT';
}
