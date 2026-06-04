<?php

namespace Flyokai\Application\Base;

use Laminas\Db\Sql\Where;
use Flyokai\ApplicationCore\Exception\EntityNotFoundException;
use Laminas\Db\Sql\Predicate\Operator;
use Laminas\Db\Sql\ExpressionInterface;
use Laminas\Db\Sql\Predicate\PredicateSet;
use Laminas\Db\Sql\Literal;
use Laminas\Db\Sql\Predicate\In;
use Laminas\Db\Sql\Predicate\NotIn;
use \Laminas\Db\Sql\Predicate\PredicateInterface;

/**
 * @template TKey
 * @template TValue
 */
trait RepositoryCollectionTrait
{
    /**
     * @return \ArrayObject<TKey, TValue>
     */
    public function getCollection(array $criteria = [], string $itemClassName = ''): mixed
    {
        $dbAdapter = $this->dbAdapter();
        $tableGateway = $this->tableGateway($dbAdapter);

        $where = new Where();
        $sql = $tableGateway->getSql();
        $sql->setTable([$this->tableAlias => $sql->getTable()]);
        $select = $tableGateway->getSql()->select();
        if (isset($criteria['columns'])) {
            $preparedcolumns = [];
            foreach ($criteria['columns'] as $columnAlias => $columnName) {
                if ($columnName instanceof Literal) {
                    $preparedcolumns[$columnAlias] = $columnName;
                    continue;
                }
                if ($columnName == '*' || str_contains($columnName, '*')) {
                    $preparedcolumns[] = $columnName;
                    continue;
                }
                if (!is_int($columnAlias)) {
                    $preparedcolumns[$columnAlias] = $this->processColumnName($columnName);
                } else {
                    $preparedcolumns[$columnName] = $this->processColumnName($columnName);
                }
            }
            $select->columns($preparedcolumns, false);
        }
        if (is_array($criteria)) {
            if (isset($criteria['and'])) {
                $andDistinctCriteria = [];
                foreach ($criteria['and'] as $field => $value) {
                    if ($field === 'or' && is_array($value)) {
                        $this->popualateOr($where, $value);
                    } else {
                        $andDistinctCriteria[$field] = $value;
                    }
                }
                $this->popualateAnd($where, $andDistinctCriteria);
            }
            if (isset($criteria['or'])) {
                $orDistinctCriteria = [];
                foreach ($criteria['or'] as $field => $value) {
                    if ($field === 'and' && is_array($value)) {
                        $this->popualateAnd($where, $value);
                    } else {
                        $orDistinctCriteria[$field] = $value;
                    }
                }
                $this->popualateOr($where, $orDistinctCriteria);
            }
            if (isset($criteria['count'])) {
                $select->limit($criteria['count']);
            }
            if (isset($criteria['order'])) {
                $sortOrder = [];
                foreach ($criteria['order'] as $orderType => $fields) {
                    foreach ($fields as $field) {
                        if (is_array($field)) {
                            $sortOrder[] = sprintf("%s %s", $field['alias'], $orderType);
                        } else {
                            $sortOrder[] = sprintf("%s %s", $this->processColumnName($field), $orderType);
                        }
                    }

                }
                $select->order($sortOrder);
            }
            if (isset($criteria['joins'])) {
                foreach ($criteria['joins'] as $tableAlias => $conditions) {
                    $condition = '';
                    $whereJoin = null;
                    if (is_array($conditions['join_condition'])) {
                        $whereJoin = $predicate = new Where();
                        $nested = count($conditions['join_condition']) > 1;
                        if ($nested) {
                            $predicate = $whereJoin->nest();
                        }
                        foreach ($conditions['join_condition'] as $baseTableColumn => $joinConditionField) {
                            if ($joinConditionField instanceof ExpressionInterface && is_int($baseTableColumn)) {
                                $predicate->addPredicate($joinConditionField);
                            } else {
                                $columnName = $this->processColumnName($baseTableColumn);
                                if (!is_array($joinConditionField)) {
                                    $predicate->equalTo($columnName, $joinConditionField);
                                } else {
                                    $nestedPredicate = $predicate;
                                    if (isset($joinConditionField['additional'])) {
                                        $nestedPredicate = $predicate->nest();
                                    }
                                    if (isset($joinConditionField['predicate'])) {
                                        $nestedPredicate->addPredicate(
                                            $joinConditionField['predicate'],
                                            $joinConditionField['combine']
                                        );
                                    } else {
                                        $nestedPredicate->addPredicate(
                                            new Operator(
                                                $columnName,
                                                $joinConditionField['condition'],
                                                $joinConditionField['value'],
                                                ExpressionInterface::TYPE_IDENTIFIER,
                                                $joinConditionField['type']
                                            ),
                                            PredicateSet::COMBINED_BY_AND
                                        );
                                    }
                                    if (isset($joinConditionField['additional'])) {
                                        if (!$this->isAssociative($joinConditionField['additional'])) {
                                            foreach ($joinConditionField['additional'] as $field) {
                                                $this->processAddtional($nestedPredicate, $field, $columnName);
                                            }
                                        } else {
                                            $this->processAddtional(
                                                $nestedPredicate,
                                                $joinConditionField['additional'],
                                                $columnName
                                            );
                                        }
                                        $predicate = $nestedPredicate;
                                    }
                                }
                            }
                            if ($nested && $baseTableColumn !== array_key_last($conditions['join_condition'])) {
                                $predicate->and;
                            }
                        }
                        if ($nested) {
                            $predicate->unnest();
                        }
                    } else {
                        $condition = $conditions['join_condition'];
                    }
                    $select->join(
                        [$tableAlias => $conditions['table_name']],
                        $whereJoin ?? $condition,
                        $conditions['fields'],
                        $conditions['type']
                    );
                }
            }
            if (isset($criteria['group'])) {
                $select->group($criteria['group']);
            }
        }
        $select->where($where);
        $resultSet = $tableGateway->selectWith($select);
        if ($itemClassName) {
            $result = new \ArrayObject();
            foreach ($resultSet as $row) {
                $row = call_user_func([$itemClassName, 'tuneDbRow'], $row);
                $result[] = call_user_func([$itemClassName, 'fromArray'], $row);
            }
        } else {
            $result = new $this->collectionClass();
            foreach ($resultSet as $row) {
                $row = call_user_func([$this->itemClassName(true), 'tuneDbRow'], $row);
                $result[] = call_user_func([$this->itemClassName(true), 'fromArray'], $row);
            }
        }

        return $result ?? throw new EntityNotFoundException(sprintf(
            'Entity collection "%s" by search criteria is empty.', $this->entityType()
        ));
    }

    private function isAssociative(array $array): bool
    {
        if (empty($array)) {
            return false;
        }

        if (function_exists('array_is_list')) {
            return !array_is_list($array);
        }

        return array_keys($array) !== range(0, count($array) - 1);
    }


    private function processAddtional(&$predicate, $joinConditionField, $columnName = '')
    {
        if (isset($joinConditionField['predicate'])) {
            $predicate->addPredicate(
                $joinConditionField['predicate'],
                $joinConditionField['combine']
            );
        } else {
            $predicate->addPredicate(
                new Operator(
                    $columnName,
                    $joinConditionField['condition'],
                    $joinConditionField['value'],
                    ExpressionInterface::TYPE_IDENTIFIER,
                    $joinConditionField['type']
                ),
                $joinConditionField['combine']
            );
        }
    }

    protected function popualateOr(Where $where, $values): void
    {
        $nest = $where->nest();
        foreach ($values as $column => $value) {
            $columnName = $this->processColumnName($column);
            if (is_array($value)) {
                foreach ($value as $operator => $valueItem) {
                    if (is_int($operator)) {
                        if ($valueItem instanceof PredicateInterface) {
                            $nest->addPredicate(
                                $valueItem,
                                PredicateSet::COMBINED_BY_OR
                            );
                        } else {
                            $nest->equalTo($columnName, $valueItem);
                            if ($operator !== array_key_last($value)) {
                                $nest->or;
                            }
                        }
                    } else {
                        if ($operator == 'in') {
                            $predicate = new In($columnName, $valueItem);
                        } elseif ($operator == 'nin') {
                            $predicate = new NotIn($columnName, $valueItem);
                        } else {
                            $predicate =  new Operator(
                                $columnName,
                                $operator,
                                $valueItem,
                                ExpressionInterface::TYPE_IDENTIFIER,
                                ExpressionInterface::TYPE_VALUE
                            );
                        }
                        $nest->addPredicate(
                            $predicate,
                            PredicateSet::COMBINED_BY_OR
                        );
                    }
                }
            } else {
                $nest->equalTo($columnName, $value);
            }
            if ($column !== array_key_last($values)) {
                $nest->or;
            }
        }
        $nest->unnest();
    }

    protected function popualateAnd(Where $where, $values): void
    {
        $nest = $where->nest();
        foreach ($values as $column => $value) {
            $columnName = $this->processColumnName($column);
            if (is_array($value)) {
                foreach ($value as $operator => $valueItem) {
                    if (is_int($operator)) {
                        if ($valueItem instanceof PredicateInterface) {
                            $nest->addPredicate(
                                $valueItem,
                                PredicateSet::COMBINED_BY_AND
                            );
                        } else {
                            $nest->equalTo($columnName, $valueItem);
                            if ($operator !== array_key_last($value)) {
                                $nest->and;
                            }
                        }

                    } else {
                        if ($operator == 'in') {
                            $predicate = new In($columnName, $valueItem);
                        } elseif ($operator == 'nin') {
                            $predicate = new NotIn($columnName, $valueItem);
                        } else {
                           $predicate = new Operator(
                               $columnName,
                               $operator,
                               $valueItem,
                               ExpressionInterface::TYPE_IDENTIFIER,
                               ExpressionInterface::TYPE_VALUE
                           );
                        }
                        $nest->addPredicate(
                            $predicate,
                            PredicateSet::COMBINED_BY_AND
                        );
                    }
                }
            } else {
                $nest->equalTo($columnName, $value);
            }
            if ($column !== array_key_last($values)) {
                $nest->and;
            }
        }
        $nest->unnest();
    }

    protected function processColumnName(string $columnName, string $pattern = "%s.%s"): string
    {
        if (strpos($columnName, '.') === false) {
            $columnName = sprintf($pattern, $this->tableAlias, $columnName);
        }
        return $columnName;
    }
}
