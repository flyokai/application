<?php

namespace Flyokai\Application\Console\Command\Http;

use Flyokai\Application\Console\Helper\PidFile;
use Flyokai\DataMate\Helper\SelfFactory;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

class ServerStop extends Command
{
    use SelfFactory;
    use PidFile;
    protected function configure()
    {
        $this->setName('http:stop');
        $this
            ->addOption(
                'pid-file',
                'p',
                InputOption::VALUE_REQUIRED,
                'File which holds http server PID',
            )
        ;
        $this->setHelp("Example: http:stop -f /path/to/http-server.pid");
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $pidFile = $input->getOption('pid-file');
        $pid = $this->fileToPid((string)$pidFile);
        $output->writeln('Sending stop signal to http server');
        posix_kill($pid, \SIGINT);
        $output->writeln('Stop signal was sent successfully');
        $output->writeln('Check http server log for result');
        return \Symfony\Component\Console\Command\Command::SUCCESS;
    }
}
