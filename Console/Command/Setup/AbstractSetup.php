<?php

namespace Flyokai\Application\Console\Command\Setup;

use Amp\Injector\Container as AmpDiContainer;
use Amp\Injector\Meta\ParameterAttribute\FactoryParameter;
use Amp\Injector\Meta\ParameterAttribute\ServiceParameter;
use Amp\Injector\Provider;
use Flyokai\Application\Console\InputDefinition\SymfonyBuilder as InputDefinitionBuilder;
use Flyokai\ApplicationCore\Setup\Step\Installed as InstalledSteps;
use Flyokai\ApplicationCore\Setup\Step\LimitPatrol;
use Flyokai\ApplicationCore\Setup\StepContainer;
use Flyokai\Application\Setup\StepContext;
use Flyokai\Generic\Tuner as InputTuner;
use Flyokai\SymfonyConsole\Input\InputState as InputState;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Helper\HelperInterface;
use Symfony\Component\Console\Helper\QuestionHelper;
use Symfony\Component\Console\Input\InputDefinition;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

abstract class AbstractSetup extends Command
{
    /**
     * @param AmpDiContainer<Provider> $diContainer
     * @param InputDefinitionBuilder $definitionBuilder
     * @param InputTuner<InputInterface> $inputTuner
     * @param \Closure(InputInterface, OutputInterface, QuestionHelper, InputDefinition, \Closure(string): HelperInterface): InputState $inputStateFactory
     * @param string|null $name
     */
    public function __construct(
        #[ServiceParameter] protected AmpDiContainer              $diContainer,
        #[FactoryParameter(InputState::class)] protected \Closure $inputStateFactory,
        protected InputDefinitionBuilder                          $definitionBuilder,
        protected InputTuner                                      $inputTuner,
        ?string                                                   $name = null
    ) {
        parent::__construct($name);
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $input = $this->tuneInput($input, $output);
        $installedSteps = new InstalledSteps;
        $this->initInstalledSteps($installedSteps);
        $context = new StepContext(
            container: $this->diContainer,
            input: $input,
            output: $output,
            stepPatrol: new LimitPatrol($installedSteps),
            installedSteps: $installedSteps,
            question: $this->getHelper('question'),
            helper: $this->getHelper(...),
        );
        /** @var StepContainer $install */
        $install = $this->diContainer->get('install:root');
        $install->execute($context);
        /** @var StepContainer $upgrade */
        $upgrade = $this->diContainer->get('upgrade:root');
        $upgrade->execute($context);

        $storageDir = $this->getConstant('FLYOK_STORAGE_DIR').'/setup';
        if (!is_dir($storageDir)) {
            mkdir($storageDir);
        }
        \Laminas\Config\Factory::toFile(
            $storageDir.'/steps.installed.php',
            $installedSteps->toArray()
        );

        return \Symfony\Component\Console\Command\Command::SUCCESS;
    }

    protected function tuneInput(InputInterface $input, OutputInterface $output): InputInterface
    {
        $state = ($this->inputStateFactory)(
            $input,
            $output,
            // @phpstan-ignore-next-line
            $this->getHelper('question'),
            $this->inputDefinition(),
            $this->getHelper(...),
        );
        /** @var InputState $state */
        $state = $this->inputTuner->tune($state);
        return $state->input;
    }

    protected ?InputDefinition $inputDefinition = null;
    protected function inputDefinition(): InputDefinition
    {
        if ($this->inputDefinition === null) {
            $this->inputDefinition = $this->definitionBuilder->build();
        }
        return $this->inputDefinition;
    }

    protected function getConstant(string $const): string
    {
        return \defined($const) ? constant($const) : throw new \RuntimeException('Unknown const: ' . $const);
    }

    abstract protected function initInstalledSteps(InstalledSteps $installedSteps): void;
}
