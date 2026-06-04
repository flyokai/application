<?php

namespace Flyokai\Application\Console;

use Amp\Injector\Container as AmpDiContainer;
use Amp\Injector\Meta\ParameterAttribute\FactoryParameter;
use Amp\Injector\Meta\ParameterAttribute\ServiceParameter;
use Amp\Injector\Provider;
use Flyokai\Application\Console\Execution\SymfonyContext;
use Flyokai\Application\Console\InputDefinition\SymfonyBuilder as InputDefinitionBuilder;
use Flyokai\Generic\Execution;
use Flyokai\Generic\Tuner as InputTuner;
use Flyokai\SymfonyConsole\Input\InputState as InputState;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Helper\HelperInterface;
use Symfony\Component\Console\Helper\QuestionHelper;
use Symfony\Component\Console\Input\InputDefinition;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

abstract class AbstractCommand extends Command
{
    /**
     * @param AmpDiContainer<Provider> $diContainer
     * @param InputDefinitionBuilder $definitionBuilder
     * @param InputTuner<InputInterface> $inputTuner
     * @param \Closure(InputInterface, OutputInterface, QuestionHelper, InputDefinition, \Closure(string): HelperInterface): InputState $inputStateFactory
     * @param \Closure(InputInterface, OutputInterface, QuestionHelper, InputDefinition, \Closure(string): HelperInterface): SymfonyContext $contextFactory
     * @param Execution<SymfonyContext> $execution
     * @param string|null $name
     */
    public function __construct(
        #[ServiceParameter] protected AmpDiContainer                  $diContainer,
        #[FactoryParameter(InputState::class)] protected \Closure     $inputStateFactory,
        #[FactoryParameter(SymfonyContext::class)] protected \Closure $contextFactory,
        protected InputDefinitionBuilder                              $definitionBuilder,
        protected InputTuner                                          $inputTuner,
        protected Execution                                           $execution,
        ?string                                                       $name = null
    ) {
        parent::__construct($name);
    }

    protected function configure()
    {
        $this->setDefinition(
            $this->inputDefinition()
        );
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $input = $this->tuneInput($input, $output);
        $context = ($this->contextFactory)(
            $input,
            $output,
            // @phpstan-ignore-next-line
            $this->getHelper('question'),
            $this->inputDefinition(),
            $this->getHelper(...),
        );
        $this->execution->execute($context);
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
}
