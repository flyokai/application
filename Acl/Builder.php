<?php

namespace Flyokai\Application\Acl;

use Flyokai\Application\Acl\Builder\LaminasState;
use Flyokai\Generic\BuilderImpl as GenericBuilder;
use Flyokai\Generic\Tuner;
use Laminas\Permissions\Acl\Acl as LaminasAcl;

/**
 * @extends GenericBuilder<LaminasAcl>
 */
class Builder extends GenericBuilder
{
    /**
     * @param \Closure():LaminasState $stateFactory
     * @param Tuner<LaminasAcl> $tuner
     */
    public function __construct(
        \Closure $stateFactory,
        Tuner $tuner
    )
    {
        parent::__construct($stateFactory, $tuner);
    }
}
