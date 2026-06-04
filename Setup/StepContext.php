<?php

namespace Flyokai\Application\Setup;

use Amp\Injector\Container;
use Amp\Injector\Provider;
use Symfony\Component\Console\Helper\HelperInterface;
use Symfony\Component\Console\Helper\QuestionHelper;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Flyokai\ApplicationCore\Setup\Step\Installed as InstalledSteps;
use Flyokai\ApplicationCore\Setup\Step\Patrol as StepPatrol;

class StepContext implements DbContext
{
    /**
     * @param Container<Provider> $container
     * @param InputInterface $input
     * @param OutputInterface $output
     * @param StepPatrol $stepPatrol
     * @param InstalledSteps $installedSteps
     * @param QuestionHelper $question
     * @param \Closure(string): HelperInterface $helper
     */
    public function __construct(
        protected Container $container,
        protected InputInterface $input,
        protected OutputInterface $output,
        protected StepPatrol $stepPatrol,
        protected InstalledSteps $installedSteps,
        protected QuestionHelper $question,
        protected \Closure $helper
    ) {
    }

    public function getInstalledSteps(): InstalledSteps
    {
        return $this->installedSteps;
    }

    public function getStepPatrol(): StepPatrol
    {
        return $this->stepPatrol;
    }

    public function getDiContainer(): Container
    {
        return $this->container;
    }

    public function getInput(): InputInterface
    {
        return $this->input;
    }

    public function getOutput(): OutputInterface
    {
        return $this->output;
    }

    protected ?DbStepHelper $dbHelper=null;

    public function setDbHelper(?DbStepHelper $dbHelper): self
    {
        $this->dbHelper = $dbHelper;
        return $this;
    }

    /**
     * @return DbStepHelper
     *
     * @throws \RuntimeException
     */
    public function getDbHelper(): DbStepHelper
    {
        return $this->dbHelper ?? throw new \RuntimeException('Db helper not defined');
    }

    public function getQuestion(): QuestionHelper
    {
        return $this->question;
    }

    public function getInputHelper(string $name): HelperInterface
    {
        return ($this->helper)($name);
    }

}
