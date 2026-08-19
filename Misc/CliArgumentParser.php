<?php

namespace Flyokai\Application\Misc;

use League\CLImate\Argument\Manager as CliArgumentManager;

class CliArgumentParser
{
    public static function parseArguments($args, $argc, $argv, $needScript)
    {
        $flags = [];

        foreach ($args as $arg) {
            if (isset($arg['prefix'])) {
                $flags['-' . $arg['prefix']] = $arg['noValue'] ?? false;
            }

            if (isset($arg['longPrefix'])) {
                $flags['--' . $arg['longPrefix']] = $arg['noValue'] ?? false;
            }
        }

        $arguments = new CliArgumentManager();
        $arguments->add($args);

        try {
            $workerArguments = [];

            for ($i = 1; $i < $argc; $i++) {
                if ($argv[$i] === '--') {
                    $workerArguments = array_slice($argv, $i + 1);
                    $argv = array_slice($argv, 0, $i);
                    break;
                }

                if (isset($flags[$argv[$i]])) {
                    if (!$flags[$argv[$i]]) {
                        $i++;
                    }
                } elseif ($argv[0] === "-") {
                    throw new \Exception("Unknown command line option: {$argv[$i]}");
                }
            }

            $arguments->parse($argv);

        } catch (\Exception $e) {
            echo "Invalid arguments: " . $e->getMessage() . PHP_EOL . PHP_EOL;
            exit(1);
        }
        return [$arguments, $workerArguments];
    }
}
