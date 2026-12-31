<?php

namespace Flyokai\Application\Setup;

use Flyokai\ApplicationCore\Setup\Context;

/**
 * Cluster-only extension of the public {@see Context} setup contract that exposes
 * the {@see DbStepHelper} (async DB adapter wrapper). Kept out of the public
 * application-core Context so that package carries no dependency on the
 * cluster-only DbStepHelper — sync hosts (Shopware embedding) never touch it.
 */
interface DbContext extends Context
{
    public function setDbHelper(?DbStepHelper $dbHelper): self;
    public function getDbHelper(): DbStepHelper;
}
