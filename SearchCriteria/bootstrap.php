<?php

use Flyokai\Application\Bootstrap\Registry;
use Flyokai\SearchCriteria\Bootstrap\Bootstrap;

Registry::addModule(
    'flyokai/search-criteria',
    Bootstrap::class,
    after: ['flyokai/db-schema']
);
