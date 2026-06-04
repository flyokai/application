<?php

namespace Flyokai\Application\Console\Command;

use Amp\Injector\Container as AmpDiContainer;
use Amp\Injector\Meta\ParameterAttribute\ServiceParameter;
use Flyokai\Application\Bootstrap\Registry;
use Flyokai\DataMate\Helper\SelfFactory;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * `doctor` — diagnostics for an installed Flyokai project.
 *
 * Walks Registry::modules(), prints the discovered DI container summary,
 * runs db-schema discovery + diff in dry-run mode, and reports the gap to
 * a healthy install. Useful for new projects ("why isn't my module loading?").
 *
 * Run:
 *   bin/flyok-console doctor
 *   bin/flyok-console doctor --schema
 *   bin/flyok-console doctor --modules
 */
class Doctor extends Command
{
    use SelfFactory;

    public function __construct(
        #[ServiceParameter] protected AmpDiContainer $diContainer,
        ?string $name = null,
    ) {
        parent::__construct($name);
    }

    protected function configure(): void
    {
        $this->setName('doctor');
        $this->setDescription('Diagnose a Flyokai install — modules, DI, and schema state.');
        $this->addOption('modules', null, null, 'Print only the registered modules.');
        $this->addOption('schema',  null, null, 'Run db-schema discovery + diff in dry-run mode.');
        $this->addOption('di',      null, null, 'Print only the DI container ID list.');
        parent::configure();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $only = [
            'modules' => (bool) $input->getOption('modules'),
            'schema'  => (bool) $input->getOption('schema'),
            'di'      => (bool) $input->getOption('di'),
        ];
        $all = !($only['modules'] || $only['schema'] || $only['di']);

        if ($all || $only['modules']) {
            $this->printModules($output);
        }

        if ($all || $only['di']) {
            $this->printDi($output);
        }

        if ($all || $only['schema']) {
            $this->printSchema($output);
        }

        return Command::SUCCESS;
    }

    private function printModules(OutputInterface $output): void
    {
        $output->writeln('<info>== Modules ==</info>');
        $modules = Registry::modules();

        if (!$modules) {
            $output->writeln('  <comment>No modules registered. Did your packages call Registry::addModule()?</comment>');
            return;
        }

        foreach ($modules as $name => $module) {
            $bootstrap = is_object($module) ? $module::class : (string) $module;
            $output->writeln(sprintf('  - %-30s %s', $name, $bootstrap));
        }
        $output->writeln(sprintf('  <fg=cyan>Total: %d module(s)</>', count($modules)));
    }

    private function printDi(OutputInterface $output): void
    {
        $output->writeln('<info>== DI container ==</info>');

        // The container exposes a list of registered identifiers via PSR-11 has(); we can't
        // cheaply enumerate without container-internal APIs. Show selected key services.
        $candidates = [
            'httpRouterBuilder:default',
            'cli:command:loader',
            'cli:app',
            'dataServerRunner:default',
            'dataServerBuilder:default',
            'dataRouterBuilder:default',
            'indexerFacade:items',
        ];

        foreach ($candidates as $id) {
            $present = $this->diContainer->has($id) ? '<fg=green>✓</>' : '<fg=red>✗</>';
            $output->writeln(sprintf('  %s %s', $present, $id));
        }

        $output->writeln('  <fg=cyan>(showing key services only — DI does not expose a full ID list)</>');
    }

    private function printSchema(OutputInterface $output): void
    {
        $output->writeln('<info>== Schema (db-schema dry-run) ==</info>');

        $discoveryClass    = '\\Flyokai\\DbSchema\\Discovery\\SchemaDiscovery';
        $introspectorClass = '\\Flyokai\\DbSchema\\Introspection\\SchemaIntrospector';
        $differClass       = '\\Flyokai\\DbSchema\\Diff\\SchemaDiffer';

        if (!class_exists($discoveryClass)) {
            $output->writeln('  <comment>flyokai/db-schema not installed — skipping.</comment>');
            return;
        }

        try {
            /** @var object $discovery */
            $discovery = new $discoveryClass();
            $declared  = $discovery->discoverFromModules(\Flyokai\Application\Bootstrap\Registry::modules());

            $tableCount = count($declared->tables);
            $output->writeln(sprintf('  Discovered %d #[Table]-tagged DTO(s).', $tableCount));

            if ($tableCount === 0) {
                return;
            }

            // Best-effort introspection if a connection is available.
            try {
                $adapter = $this->diContainer->has(\Laminas\Db\Adapter\Adapter::class)
                    ? $this->diContainer->get(\Laminas\Db\Adapter\Adapter::class)
                    : null;

                if ($adapter && class_exists($introspectorClass) && class_exists($differClass)) {
                    /** @var object $introspector */
                    $introspector = new $introspectorClass($adapter);
                    $existing     = $introspector->introspect(array_keys($declared->tables));

                    /** @var object $differ */
                    $differ = new $differClass();
                    $plan   = $differ->diff($declared, $existing);

                    $opsByKind = [];
                    foreach ($plan->tables as $diff) {
                        $opsByKind[$diff->kind] = ($opsByKind[$diff->kind] ?? 0) + 1;
                    }

                    foreach ($opsByKind as $kind => $count) {
                        $output->writeln(sprintf('  %s: %d table(s)', $kind, $count));
                    }
                } else {
                    $output->writeln('  <comment>No DB adapter wired into DI — introspection skipped.</comment>');
                }
            } catch (\Throwable $e) {
                $output->writeln(sprintf('  <comment>Introspection failed: %s</comment>', $e->getMessage()));
            }
        } catch (\Throwable $e) {
            $output->writeln(sprintf('  <error>Schema discovery failed: %s</error>', $e->getMessage()));
        }
    }
}
