<?php

namespace Flyokai\Application\Setup;

use Amp\Injector\Meta\ParameterAttribute\FactoryParameter;
use Flyokai\Application\Application\AbortException;
use Flyokai\DataMate\Helper\SelfFactory;
use Flyokai\SymfonyConsole\Input\Helper\SelectionValidator;
use Flyokai\SymfonyConsole\Input\QuestionFactory;
use Laminas\Db\Adapter\Adapter;
use Laminas\Db\Metadata\Source\AbstractSource;
use Laminas\Db\Metadata\Source\Factory;
use Laminas\Db\Sql\Ddl;
use Laminas\Db\Sql\Platform\PlatformDecoratorInterface;
use Laminas\Db\Sql\Select;
use Laminas\Db\Sql\Sql;
use Laminas\Db\Sql\TableIdentifier;
use Symfony\Component\Console\Helper\QuestionHelper;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use function Flyokai\DataMate\getObjectPrivateProperty;
use function Flyokai\DataMate\setObjectPrivateProperty;

class DbStepHelper
{
    use SelfFactory;

    protected Sql $sql;
    protected AbstractSource $metadata;
    protected SelectionValidator $soValidator;

    public const SO_SKIP = 's';
    public const SO_ABORT = 'a';
    public const SO_RECREATE = 'r';

    /**
     * @param Adapter $adapter
     * @param \WeakReference<Context> $context
     */
    public function __construct(
        protected Adapter $adapter,
        protected \WeakReference $context,
        #[FactoryParameter(SelectionValidator::class)] protected \Closure $selectionValidatorFactory,
        protected string $defaultSelectionAction = self::SO_SKIP
    )
    {
        $this->sql = new Sql($adapter);
        $this->metadata = Factory::createSourceFromAdapter($adapter);
        $this->soValidator = ($this->selectionValidatorFactory)([
            self::SO_SKIP => 'Skip',
            self::SO_ABORT => 'Abort',
            self::SO_RECREATE => 'Recreate[Drop/Create]',
        ]);
    }

    public function isInteractive()
    {
        return $this->context()->getInput()->isInteractive();
    }

    public function getAdapter(): Adapter
    {
        return $this->adapter;
    }

    protected function input(): InputInterface
    {
        return $this->context()->getInput();
    }

    protected function output(): OutputInterface
    {
        return $this->context()->getOutput();
    }

    protected function question(): QuestionHelper
    {
        return $this->context()->getQuestion();
    }

    /**
     * @throws AbortException
     */
    public function runCreateTable(Ddl\CreateTable $table)
    {
        [$tableName, $schema] = $this->resolveTableName($table);
        $tableExist = in_array($tableName, $this->metadata->getTableNames($schema));
        if ($tableExist) {
            $action = $this->defaultSelectionAction;
            if ($this->isInteractive()) {
                $amplifiers['validator'] = $this->soValidator->validate(...);
                $action = $this->question()->ask($this->input(), $this->output(), QuestionFactory::requiredQuestion(
                    sprintf('Table "%s" already exists: %s?', $tableName, $this->soValidator->selectionString()),
                    amplifiers: $amplifiers
                ));
            }
            if ($action=='r') {
                $this->runDropTable($tableName);
                $this->executeCreateTable($table);
            } elseif ($action=='a') {
                throw AbortException::userAbort();
            }
        } else {
            $this->executeCreateTable($table);
        }
    }

    protected function executeCreateTable(Ddl\CreateTable $table): void
    {
        $this->runDdlQuery(
            $this->sql->buildSqlString($table),
        );
    }

    public function runAlterTable(Ddl\AlterTable $table): void
    {
        $this->runDdlQuery(
            $this->sql->buildSqlString($table),
        );
    }

    public function runDropTable(Ddl\DropTable|TableIdentifier|string $drop): void
    {
        if (!$drop instanceof Ddl\DropTable) {
            $drop = new Ddl\DropTable($drop);
        }
        $this->runDdlQuery(
            $this->sql->buildSqlString($drop)
        );
    }

    public function runDdlQuery(string $sql): void
    {
        $this->runQuery($sql);
        $this->resetMetadata();
    }
    public function runQuery(string $sql): void
    {
        $this->adapter->query($sql, Adapter::QUERY_MODE_EXECUTE);
    }

    /**
     * @return array{string|null, string|null}
     */
    public function resolveTableName(Ddl\CreateTable $table): array
    {
        if ($table instanceof PlatformDecoratorInterface) {
            $table = getObjectPrivateProperty($table, 'subject');
        }
        $table = getObjectPrivateProperty($table, 'table');
        if ($table instanceof TableIdentifier) {
            return $table->getTableAndSchema();
        } elseif ($table instanceof Select) {
            return [null, null];
        } else {
            return [$table, null];
        }
    }

    protected function resetMetadata()
    {
        setObjectPrivateProperty($this->metadata, 'data', [], AbstractSource::class);
    }

    /**
     * @return Context
     *
     * @throws \RuntimeException
     */
    protected function context(): Context
    {
        return $this->context->get() ?? throw new \RuntimeException('Setup context not defined');
    }

    public function startSetup(): self
    {
        $this->runQuery("SET SQL_MODE=''");
        $this->runQuery("SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0");
        $this->runQuery("SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO'");
        return $this;
    }
    public function finishSetup(): self
    {
        $this->runQuery("SET SQL_MODE=IFNULL(@OLD_SQL_MODE,'')");
        $this->runQuery("SET FOREIGN_KEY_CHECKS=IF(@OLD_FOREIGN_KEY_CHECKS=0, 0, 1)");
        return $this;
    }
}
