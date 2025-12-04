<?php

namespace Flyokai\Application\Setup;

use Amp\Injector\Container;
use Amp\Injector\Provider;
use Symfony\Component\Console\Helper\HelperInterface;
use Symfony\Component\Console\Helper\QuestionHelper;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Flyokai\Application\Setup\Step\Patrol as StepPatrol;
use Flyokai\Application\Setup\Step\Installed as InstalledSteps;

interface Context
{
    public function getInstalledSteps(): InstalledSteps;
    public function getStepPatrol(): StepPatrol;

    /**
     * @return Container<Provider>
     */
    public function getDiContainer(): Container;
    public function getInput(): InputInterface;
    public function getOutput(): OutputInterface;
    public function setDbHelper(?DbStepHelper $dbHelper): self;
    public function getDbHelper(): DbStepHelper;
    public function getQuestion(): QuestionHelper;
    public function getInputHelper(string $name): HelperInterface;
}
