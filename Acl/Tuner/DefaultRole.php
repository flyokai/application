<?php

namespace Flyokai\Application\Acl\Tuner;

use Flyokai\Application\Acl\AclProvider;
use Flyokai\Application\Acl\Builder\LaminasState;
use Flyokai\Generic\State;
use Flyokai\Generic\Tuner;

/**
 * @implements Tuner<LaminasState>
 */
class DefaultRole implements Tuner
{
    /**
     * @param LaminasState $state
     * @return LaminasState
     */
    public function tune(State $state): LaminasState
    {
        $state->acl->addRole(AclProvider::ADMIN_ROLE);
        $state->acl->allow(AclProvider::ADMIN_ROLE);
        return $state;
    }
}
