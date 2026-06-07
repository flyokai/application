<?php

namespace Flyokai\Application\Acl\Resource;

class TreeNode implements \RecursiveIterator
{
    /**
     * @param string $id
     * @param string $label
     * @param array<string, TreeNode>|null $children
     */
    public function __construct(
        public readonly string $id,
        public readonly string $label,
        public readonly ?array $children=null,
    )
    {
    }

    public function hasChildren(): bool
    {
        $current = $this->current();
        return $current && $current->children;
    }

    /**
     * @return \RecursiveIterator<string, TreeNode>|null
     */
    public function getChildren(): ?\RecursiveIterator
    {
        $current = $this->current();
        return $current && $current->children ? $current : null;
    }

    public function current(): ?TreeNode
    {
        return $this->getInnerIterator()->current();
    }

    public function next(): void
    {
        $this->getInnerIterator()->next();
    }

    public function key(): string
    {
        return $this->getInnerIterator()->key();
    }

    public function valid(): bool
    {
        return $this->getInnerIterator()->valid();
    }

    public function rewind(): void
    {
        $this->getInnerIterator()->rewind();
    }

    private ?\Iterator $innerIterator = null;
    /**
     * @return \Iterator<string, TreeNode>
     */
    private function getInnerIterator(): \Iterator
    {
        if ($this->innerIterator === null) {
            $this->innerIterator = new \ArrayIterator($this->children??[]);
        }
        return $this->innerIterator;
    }
}
