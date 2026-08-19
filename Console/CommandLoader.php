<?php

namespace Flyokai\Application\Console;

use Amp\Injector\Composition\Composition;
use Amp\Injector\Composition\CompositionImpl;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\CommandLoader\CommandLoaderInterface;
use Symfony\Component\Console\Exception\CommandNotFoundException;

class CommandLoader implements CommandLoaderInterface
{
    /**
     * @param CompositionImpl<string, \Closure(mixed ...$args):Command> $commands
     */
    public function __construct(
        protected Composition $commands
    ) {
    }

    public function get(string $name): Command
    {
        if (!$this->has($name)) {
            throw new CommandNotFoundException(sprintf('Command "%s" does not exist.', $name));
        }
        return ($this->commands->offsetGet($name))(name: $name);
    }

    public function has(string $name): bool
    {
        return $this->commands->offsetExists($name);
    }

    public function getNames(): array
    {
        $names = [];
        foreach ($this->commands as $key=>$value) {
            $names[] = $key;
        }
        return $names;
    }

}
