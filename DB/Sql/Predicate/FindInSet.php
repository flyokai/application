<?php

namespace Flyokai\Application\DB\Sql\Predicate;

use Laminas\Db\Sql\AbstractExpression;
use Laminas\Db\Sql\Predicate\PredicateInterface;

class FindInSet extends AbstractExpression implements PredicateInterface
{
    /** @var string */
    protected $specification = 'FIND_IN_SET(%1$s, %2$s)';

    /** @var string */
    protected $needle = '';

    /** @var string */
    protected $haystack = '';

    /**
     * @param string $needle
     * @param string $haystack
     */
    public function __construct($needle = null, $haystack = null)
    {
        if ($needle) {
            $this->setNeedle($needle);
        }
        if ($haystack) {
            $this->setHaystack($haystack);
        }
    }

    /**
     * @param  string $specification
     * @return $this Provides a fluent interface
     */
    public function setSpecification($specification)
    {
        $this->specification = $specification;
        return $this;
    }

    /**
     * @return string
     */
    public function getSpecification()
    {
        return $this->specification;
    }

    public function getHaystack(): string
    {
        return $this->haystack;
    }

    public function setHaystack(string $haystack): self
    {
        $this->haystack = $haystack;
        return $this;
    }

    public function getNeedle(): string
    {
        return $this->needle;
    }

    public function setNeedle(string $needle): self
    {
        $this->needle = $needle;
        return $this;
    }

    /**
     * @return array
     */
    public function getExpressionData()
    {
        [$values[], $types[]] = $this->normalizeArgument($this->needle, self::TYPE_VALUE);
        [$values[], $types[]] = $this->normalizeArgument($this->haystack, self::TYPE_IDENTIFIER);
        return [
            [
                $this->specification,
                $values,
                $types,
            ],
        ];
    }
}
