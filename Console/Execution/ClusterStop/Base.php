<?php

namespace Flyokai\Application\Console\Execution\ClusterStop;

use CuyZ\Valinor\Mapper\MappingError;
use Flyokai\Application\Application\AbortException;
use Flyokai\Application\Console\Execution\SymfonyContext;
use Flyokai\Application\Console\Helper\PidFile;
use Flyokai\Generic\Execution;

/**
 * @implements Execution<SymfonyContext>
 */
class Base implements Execution
{
    use PidFile;
    /**
     */
    public function __construct(
    )
    {
    }

    /**
     * @param SymfonyContext $context
     * @return void
     *
     * @throws AbortException
     * @throws MappingError
     * @throws \JsonException
     */
    public function execute(mixed $context): void
    {
        $this->_execute($context);
    }

    /**
     * @throws AbortException
     * @throws MappingError
     * @throws \JsonException
     */
    protected function _execute(SymfonyContext $context): void
    {
        $input = $context->input;
        $output = $context->output;
        $pidFile = $input->getOption('pid-file');
        $pid = $this->fileToPid((string)$pidFile);
        $output->writeln('Sending stop signal to cluster');
        posix_kill($pid, \SIGINT);
        $output->writeln('Stop signal was sent successfully');
        $output->writeln('Check cluster log for result');
    }

}
