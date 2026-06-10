<?php

namespace Flyokai\Application\Acl\Builder;

use Flyokai\DataMate\Helper\SelfFactory;
use Flyokai\Generic\State;
use Laminas\Permissions\Acl\Acl as LaminasAcl;

/**
 * @implements State<LaminasAcl>
 */
class LaminasState implements State
{
    use SelfFactory;
    public function __construct(
        public readonly LaminasAcl $acl = new LaminasAcl
    )
    {
    }

    public function get(): LaminasAcl
    {
        return $this->acl;
    }
}
