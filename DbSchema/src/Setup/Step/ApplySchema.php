<?php

namespace Flyokai\DbSchema\Setup\Step;

use Flyokai\ApplicationCore\Setup\AbstractStep;
use Flyokai\ApplicationCore\Setup\Context;
use Flyokai\ApplicationCore\Setup\Step\Repeatable;
use Flyokai\DbSchema\Apply\SchemaApplier;
use Flyokai\DbSchema\Diff\SchemaDiffer;
use Flyokai\DbSchema\Diff\TableDiff;
use Flyokai\DbSchema\Discovery\SchemaDiscovery;
use Flyokai\DbSchema\Introspection\SchemaIntrospector;

/**
 * Repeatable setup step that reconciles the live database schema with the one
 * declared by Solid DTOs tagged with #[Table]. Runs during setup:install and
 * setup:upgrade after per-package imperative Db steps.
 *
 * Destructive operations (drop column/index/unique/FK/PK) are collected but
 * NOT applied unless the operator opts in by setting the environment variable
 * FLYOK_DB_SCHEMA_ALLOW_DESTRUCTIVE=1. Skipped ops are written to
 * FLYOK_STORAGE_DIR/setup/db-schema.pending-drops.php for review.
 */
class ApplySchema extends AbstractStep implements Repeatable
{
    protected function _execute(Context $context): void
    {
        \assert($context instanceof \Flyokai\Application\Setup\DbContext);
        $output = $context->getOutput();
        $dbHelper = $context->getDbHelper();
        $adapter = $dbHelper->getAdapter();

        $discovery = new SchemaDiscovery();
        $introspector = new SchemaIntrospector($adapter);
        $differ = new SchemaDiffer();
        $applier = new SchemaApplier($adapter);

        $declared = $discovery->discoverFromModules(\Flyokai\Application\Bootstrap\Registry::modules());
        if (!$declared->tables) {
            $output->writeln('<comment>db-schema: no #[Table]-tagged Solid DTOs discovered</comment>');
            return;
        }

        $output->writeln(sprintf(
            'db-schema: discovered <info>%d</info> declared table(s): %s',
            count($declared->tables),
            implode(', ', array_keys($declared->tables)),
        ));

        $existing = $introspector->introspect(array_keys($declared->tables));
        $plan = $differ->diff($declared, $existing);

        if ($plan->isEmpty()) {
            $output->writeln('<info>db-schema: live schema matches declared — nothing to do</info>');
            // Still fall through so writeRunSummary/writePendingDrops refresh the on-disk
            // state (clears a stale pending-drops file from a previous divergent run).
        }

        $allowDestructive = $this->isDestructiveAllowed();
        if ($allowDestructive) {
            $output->writeln('<comment>db-schema: destructive operations ENABLED (FLYOK_DB_SCHEMA_ALLOW_DESTRUCTIVE)</comment>');
        }

        $result = $applier->apply($plan, $allowDestructive);

        foreach ($result->applied as $line) {
            $output->writeln('  <info>[applied]</info> ' . $line);
        }
        foreach ($result->skippedDestructive as $line) {
            $output->writeln('  <comment>[skipped destructive]</comment> ' . $line);
        }

        $this->writeRunSummary($plan, $result);
        $this->writePendingDrops($result);
    }

    private function isDestructiveAllowed(): bool
    {
        $env = getenv('FLYOK_DB_SCHEMA_ALLOW_DESTRUCTIVE');
        return $env !== false && $env !== '' && $env !== '0';
    }

    private function writeRunSummary(\Flyokai\DbSchema\Diff\SchemaPlan $plan, \Flyokai\DbSchema\Apply\ApplyResult $result): void
    {
        if (!defined('FLYOK_STORAGE_DIR')) return;
        $file = FLYOK_STORAGE_DIR . '/setup/db-schema.last-run.php';
        $this->ensureDir(dirname($file));
        $data = [
            'timestamp' => date('c'),
            'applied' => $result->applied,
            'skipped_destructive' => $result->skippedDestructive,
            'tables' => array_map(
                static fn (TableDiff $d) => [
                    'kind' => $d->kind,
                    'columns_to_add' => array_map(static fn ($c) => $c->name, $d->columnsToAdd),
                    'columns_to_change' => array_map(static fn ($p) => $p[1]->name, $d->columnsToChange),
                    'columns_renamed' => array_map(static fn ($p) => $p[0]->name . '->' . $p[1]->name, $d->columnsRenamed),
                    'columns_to_drop' => array_map(static fn ($c) => $c->name, $d->columnsToDrop),
                ],
                $plan->tables,
            ),
        ];
        file_put_contents(
            $file,
            "<?php\nreturn " . var_export($data, true) . ";\n"
        );
    }

    private function writePendingDrops(\Flyokai\DbSchema\Apply\ApplyResult $result): void
    {
        if (!defined('FLYOK_STORAGE_DIR')) return;
        $file = FLYOK_STORAGE_DIR . '/setup/db-schema.pending-drops.php';
        $this->ensureDir(dirname($file));
        if (!$result->skippedDestructive) {
            if (is_file($file)) {
                @unlink($file);
            }
            return;
        }
        file_put_contents(
            $file,
            "<?php\nreturn " . var_export([
                'timestamp' => date('c'),
                'operations' => $result->skippedDestructive,
                'apply_by_setting' => 'FLYOK_DB_SCHEMA_ALLOW_DESTRUCTIVE=1',
            ], true) . ";\n"
        );
    }

    private function ensureDir(string $dir): void
    {
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
    }
}
