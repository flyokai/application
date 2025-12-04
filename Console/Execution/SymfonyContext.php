<?php

namespace Flyokai\Application\Console\Execution;

use Flyokai\DataMate\Helper\SelfFactory;
use Symfony\Component\Console\Helper\HelperInterface;
use Symfony\Component\Console\Helper\QuestionHelper;
use Symfony\Component\Console\Input\InputDefinition;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

class SymfonyContext
{
    use SelfFactory;

    public array $tweaks = [];

    /**
     * @param InputInterface $input
     * @param OutputInterface $output
     * @param QuestionHelper $question
     * @param InputDefinition $inputDefinition
     * @param \Closure(string): HelperInterface $helper
     */
    public function __construct(
        public readonly InputInterface $input,
        public readonly OutputInterface $output,
        public readonly QuestionHelper $question,
        public readonly InputDefinition $inputDefinition,
        public readonly \Closure $helper,
    ) {
    }

    public function addTweak(string $name, mixed $tweak)
    {
        $this->tweaks[$name] = $tweak;
    }

    public function getTweak(string $name): mixed
    {
        if (!array_key_exists($name, $this->tweaks)) {
            throw new \RuntimeException(sprintf('Tweak "%s" does not exist.', $name));
        }
        return $this->tweaks[$name];
    }

    /**
     * @param array<non-empty-string, non-empty-string> $optDtoMap
     * @return array<non-empty-string, mixed>
     */
    public function fetchInput(array $optDtoMap, bool $withDefault = false): array
    {
        $data = [];
        foreach ($optDtoMap as $dtoKey => $optName) {
            $optValue = $this->input->getOption($optName);
            $default = $this->inputDefinition->getOption($optName)->getDefault();
            if ($optValue !== $default || $withDefault) {
                $data[$dtoKey] = $optValue;
            }
        }
        return $data;
    }
}
