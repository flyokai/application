<?php

namespace Flyokai\Application\Application;

use Flyokai\Application\Bootstrap\ModuleBootstrap;
use Flyokai\Application\Bootstrap\CompositionBootstrap;

class ApplicationBootstrap implements ModuleBootstrap
{
    use CompositionBootstrap;
    public function __construct(
        /** @var array<string, ModuleBootstrap> **/
        private array $composition = [
            'base' => new BaseBootstrap,
            'cluster'  => new ClusterBootstrap,
            'worker'  => new WorkerBootstrap,
            'web'  => new WebBootstrap,
            'cli'  => new CliBootstrap,
            'setup'  => new SetupBootstrap,
        ]
    ) {
    }

    /**
     * @return ModuleBootstrap[]
     */
    protected function modules(): array
    {
        return $this->composition;
    }

}
