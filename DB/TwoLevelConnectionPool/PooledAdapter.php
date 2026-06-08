<?php

namespace Flyokai\Application\DB\TwoLevelConnectionPool;

use Laminas\Db\Adapter\Adapter;
use Laminas\Db\Adapter\AdapterInterface;
use Laminas\Db\Adapter\Profiler\ProfilerInterface;
use Laminas\Db\ResultSet\ResultSetInterface;

class PooledAdapter extends Adapter implements AdapterInterface
{
    public function __construct(
        private readonly Adapter $delegate,
        private readonly \Closure $push,
    )
    {
    }

    public function __destruct()
    {
        ($this->push)($this->delegate);
    }

    public function getDriver()
    {
        return $this->delegate->getDriver();
    }

    public function getPlatform()
    {
        return $this->delegate->getPlatform();
    }

    public function createStatement($initialSql = null, $initialParameters = null)
    {
        return $this->delegate->createStatement($initialSql, $initialParameters);
    }

    public function getCurrentSchema()
    {
        return $this->delegate->getCurrentSchema();
    }

    public function getHelpers()
    {
        $this->delegate->getHelpers();
    }

    public function getProfiler()
    {
        return $this->delegate->getProfiler();
    }

    public function setProfiler(ProfilerInterface $profiler)
    {
        return $this->delegate->setProfiler($profiler);
    }

    public function getQueryResultSetPrototype()
    {
        return $this->delegate->getQueryResultSetPrototype();
    }

    public function query(
        $sql,
        $parametersOrQueryMode = self::QUERY_MODE_PREPARE,
        ?ResultSetInterface $resultPrototype = null
    ) {
        return $this->delegate->query($sql, $parametersOrQueryMode, $resultPrototype);
    }

    public function __get($name)
    {
        return $this->delegate->__get($name);
    }

}
