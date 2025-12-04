<?php

namespace Flyokai\Application\Acl;

use Laminas\Permissions\Acl\Acl as LaminasAcl;

class AclProvider
{
    public const ADMIN_ROLE = 'admin';
    protected ?LaminasAcl $acl=null;
    public function __construct(
        protected Builder $builder,
    )
    {
    }

    public function get(): LaminasAcl
    {
        if (null === $this->acl) {
            $this->acl = $this->builder->build();
        }
        return $this->acl;
    }
}
