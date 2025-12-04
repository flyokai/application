<?php

namespace Flyokai\Application\DB;

use Laminas\Db\Adapter\Adapter;

interface ConnectionPool
{
    /**
     * @return Adapter
     */
    public function createConnection(): Adapter;
}
