<?php

namespace Flyokai\Application\Acl\Resource\Input;

class RecursiveIteratorIterator extends \RecursiveIteratorIterator
{
    protected array $treeStack = [];
    protected ?array $tree = null;

    public function __construct(\Traversable $iterator, int $mode = self::SELF_FIRST, int $flags = 0)
    {
        if ($mode!=self::SELF_FIRST) {
            throw new \InvalidArgumentException('Only SELF_FIRST mode is allowed');
        }
        parent::__construct($iterator, $mode, $flags);
    }

    protected function nipParentTree($key): mixed
    {
        $__k = $this->getParentIterator()?->key();
        return $this->treeStack[count($this->treeStack) - 2][$__k][$key]??null;
    }

    protected function tuneParentTree(string $key, mixed $value): self
    {
        $__k = $this->getParentIterator()->key();
        $this->treeStack[count($this->treeStack) - 2][$__k][$key] = $value;
        return $this;
    }

    protected function tuneCurrentTree(string $key, mixed $value): self
    {
        $__k = $this->getInnerIterator()->key();
        $this->treeStack[count($this->treeStack) - 1][$__k][$key] = $value;
        return $this;
    }

    protected function getCurrentTree()
    {
        return $this->treeStack[count($this->treeStack) - 1];
    }

    public function getPath(): array
    {
        $path = [];
        $depth = $this->getDepth();
        $level = 0;
        do {
            $path[] = $this->getSubIterator($level)->key();
        } while (++$level<=$depth);
        return $path;
    }

    public function next(): void
    {
        if ($this->valid()) {
            $parentId = $this->nipParentTree('id');
            $id = ($parentId ? $parentId . ':' : '') . $this->key();
            $this->tuneCurrentTree('id', $id);
            $this->tuneCurrentTree('label', $this->current()['label']);
        }
        parent::next();
    }

    public function beginChildren(): void
    {
        $this->treeStack[] = [];
    }

    protected function getParentIterator(): ?\RecursiveIterator
    {
        return $this->getSubIterator($this->getDepth()-1);
    }

    public function endChildren(): void
    {
        $this->tuneParentTree('children', $this->getCurrentTree());
        array_pop($this->treeStack);
    }

    public function beginIteration(): void
    {
        $this->treeStack[] = [];
    }
    public function endIteration(): void
    {
        $this->tree = array_pop($this->treeStack);
    }

    public function getTree(): array
    {
        if ($this->tree === null) {
            foreach ($this as $value) {}
        }
        return $this->tree;
    }
}
