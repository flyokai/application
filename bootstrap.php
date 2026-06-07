<?php

use Flyokai\Application\Application\ApplicationBootstrap;
use Flyokai\Application\Bootstrap\Registry;

Registry::addModule(
    'flyokai/application',
    ApplicationBootstrap::class
);
