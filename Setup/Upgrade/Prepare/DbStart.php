<?php

namespace Flyokai\Application\Setup\Upgrade\Prepare;

use Amp\Injector\Meta\ParameterAttribute\ServiceParameter;
use Laminas\Db\Adapter\Adapter;
use Flyokai\ApplicationCore\DB\ConnectionPool;
use Flyokai\ApplicationCore\Setup\AbstractStep;
use Flyokai\ApplicationCore\Setup\Context;
use Flyokai\Application\Setup\DbStepHelper;
use Flyokai\Application\DB\AsyncPdoConnectionPool;
use Flyokai\ApplicationCore\Setup\Step\Repeatable as StepRepeatable;

class DbStart extends AbstractStep implements StepRepeatable
{
    /**
     * @param \Closure(Adapter, \WeakReference<Context>):DbStepHelper $dbHelperFactory
     * @param AsyncPdoConnectionPool $connectionPool
     */
    public function __construct(
        protected \Closure  $dbHelperFactory,
        #[ServiceParameter] protected AsyncPdoConnectionPool $connectionPool,
    )
    {
    }

    protected function _execute(Context $context): void
    {
        $context->setDbHelper(
            ($this->dbHelperFactory)($this->connectionPool->createConnection(), \WeakReference::create($context))
                ->startSetup()
        );
    }
}
