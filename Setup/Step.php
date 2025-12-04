<?php

namespace Flyokai\Application\Setup;

interface Step
{
    public function execute(Context $context): void;
}
