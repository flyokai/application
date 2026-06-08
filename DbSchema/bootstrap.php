<?php

use Flyokai\Application\Bootstrap\Registry;
use Flyokai\DbSchema\Bootstrap\Bootstrap;

Registry::addModule(
    'flyokai/db-schema',
    Bootstrap::class,
    after: ['flyokai/application']
);
