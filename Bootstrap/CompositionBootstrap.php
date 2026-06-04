<?php

namespace Flyokai\Application\Bootstrap;

use Amp\Injector\Application as AmpApplication;
use Flyokai\ApplicationCore\Application\ApplicationType;
use Flyokai\Application\Bootstrap\Bootstrap as RootBootstrap;
use Flyokai\Application\Bootstrap\Type\Base as BaseBootstrap;
use Flyokai\Application\Bootstrap\Type\Web as WebBootstrap;
use Flyokai\Application\Bootstrap\Type\Cli as CliBootstrap;
use Flyokai\Application\Bootstrap\Type\Task as TaskBootstrap;
use Flyokai\Application\Bootstrap\Type\Cluster as ClusterBootstrap;
use Flyokai\Application\Bootstrap\Type\Worker as WorkerBootstrap;
use Flyokai\Application\Bootstrap\Type\Setup as SetupBootstrap;

trait CompositionBootstrap
{
    public function init(RootBootstrap $rootBootstrap): void
    {
        $modules = $this->modules();
        foreach ($modules as $module) {
            if ($this->canBootstrap($module, $rootBootstrap->getApplicationType())) {
                $module->init($rootBootstrap);
            }
        }
    }
    public function bootstrap(AmpApplication $application): void
    {
        $modules = $this->modules();
        foreach ($modules as $module) {
            if ($this->canBootstrap($module, ApplicationType::fromName($application->name))) {
                $module->bootstrap($application);
            }
        }
    }
    protected function canBootstrap(ModuleBootstrap $module, ApplicationType $applicationType): bool
    {
        if ($module instanceof BaseBootstrap) {
            return true;
        } else {
            return match ($applicationType) {
                ApplicationType::Setup => $module instanceof SetupBootstrap,
                ApplicationType::Cluster => $module instanceof ClusterBootstrap,
                ApplicationType::Cli => $module instanceof CliBootstrap,
                ApplicationType::Worker => $module instanceof WorkerBootstrap,
                ApplicationType::Task => $module instanceof TaskBootstrap,
                ApplicationType::Web => $module instanceof WebBootstrap,
            };
        }
    }
}
