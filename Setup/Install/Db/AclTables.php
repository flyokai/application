<?php

namespace Flyokai\Application\Setup\Install\Db;

use Flyokai\Application\Setup\AbstractStep;
use Flyokai\Application\Setup\Context;
use Flyokai\Application\Setup\TableName;
use Laminas\Db\Sql\Ddl;
use Laminas\Db\Sql\Ddl\Column;
use Laminas\Db\Sql\Ddl\Constraint;
use Flyokai\Application\DB\Sql\Ddl\Column as MyColumn;

class AclTables extends AbstractStep
{
    protected function _execute(Context $context): void
    {
        $invStockWebsiteTbl = (new Ddl\CreateTable(TableName::ACL_ROLE->value))
            ->addColumn(new Column\Integer(
                'role_id',
                options: ['autoincrement'=>true, 'length'=>10, 'unsigned'=>true]
            ))
            ->addColumn(new Column\Varchar(
                'name',
                length: 64,
                options: []
            ))
            ->addColumn(new Column\Varchar(
                'description',
                length: 255,
                options: []
            ))
            ->addColumn(new MyColumn\Json(
                'resources',
                options: []
            ))
            ->addConstraint(new Constraint\PrimaryKey('role_id'))
            ->addConstraint(new Constraint\UniqueKey(
                'name',
                'FLYOK_ACL_ROLE__NAME'
            ))
        ;

        $context->getDbHelper()->runCreateTable($invStockWebsiteTbl);
    }
}
