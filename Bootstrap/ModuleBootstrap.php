<?php

namespace Flyokai\Application\Bootstrap;

use Amp\Injector\Application as AmpApplication;
use CuyZ\Valinor\Mapper\MappingError;
use Flyokai\Application\Bootstrap\Bootstrap as RootBootstrap;
use Flyokai\Application\Di\DiException;

interface ModuleBootstrap
{
    /**
     * @throws MappingError
     * @throws DiException
     */
    public function init(RootBootstrap $rootBootstrap): void;
    public function bootstrap(AmpApplication $application): void;
}
