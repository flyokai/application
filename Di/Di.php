<?php

namespace Flyokai\Application\Di;

use Amp\Injector\AliasResolver;
use Amp\Injector\AliasResolverImpl;
use Amp\Injector\Definitions;

class Di
{
    public function __construct(
        public readonly Definitions $definitions,
        public readonly Definitions $runtimeDefinitions,
        public readonly AliasResolver $aliasResolver,
    )
    {
    }
}
