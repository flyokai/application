<?php

namespace Flyokai\Application\Acl;

enum Privilege: string
{
    case Create = 'create';
    case Read = 'read';
    case Update = 'update';
    case Delete = 'delete';
}
