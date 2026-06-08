<?php

namespace Flyokai\Application\Console\InputDefinition;

use Amp\Injector\Meta\ParameterAttribute\FactoryParameter;
use Flyokai\Generic\BuilderImpl as GenericBuilder;
use Flyokai\Generic\Tuner;
use Flyokai\SymfonyConsole\InputDefinition\DefinitionState;
use Symfony\Component\Console\Input\InputDefinition;

/**
 * @extends GenericBuilder<InputDefinition>
 */
class SymfonyBuilder extends GenericBuilder
{
    /**
     * @param \Closure():DefinitionState $stateFactory
     * @param Tuner<InputDefinition> $tuner
     */
    public function __construct(
        #[FactoryParameter(DefinitionState::class)] protected \Closure $stateFactory,
        Tuner                                                          $tuner
    )
    {
        parent::__construct($stateFactory, $tuner);
    }
}
