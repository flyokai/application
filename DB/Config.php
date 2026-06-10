<?php

namespace Flyokai\Application\DB;

use Amp\Mysql\MysqlConfig;

interface Config
{
    /**
     * @return array<string, mixed>
     */
    public function connectorOptions(): array;
    /**
     * @return array<string, mixed>
     */
    public function poolOptions(): array;
    public function mysqlConfig(): MysqlConfig;
}
