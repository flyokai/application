<?php

namespace Flyokai\Application\Acl\Resource\Input;

class RecursiveFilterIterator extends \RecursiveFilterIterator
{
    /**
     * @var string[]
     */
    protected array $requiredKeys = ['label'];
    /**
     * @var string[]
     */
    protected array $optionalKeys = ['id'];
    /**
     * @var string[]
     */
    protected array $skipKeys = [];
    protected string $pathStr = '';
    /**
     * @var string[]
     */
    protected array $path = [];
    protected bool $throwOnError = true;
    /**
     * @var (\Closure(string,array):void)|null
     */
    protected ?\Closure $errorCallback = null;

    /**
     * @param \RecursiveIterator $iterator
     * @param array $path
     * @param bool $throwOnError
     * @param (\Closure(string,array):void)|null $errorCallback
     */
    public function __construct(
        \RecursiveIterator $iterator
    )
    {
        parent::__construct($iterator);
        $this->skipKeys = array_unique(array_merge($this->requiredKeys, $this->optionalKeys));
    }

    public function accept(): bool
    {
        $accept = true;
        $key = $this->getInnerIterator()->key();
        $value = $this->getInnerIterator()->current();
        if (in_array($key, $this->skipKeys)) {
            $accept = false;
        } else {
            $pathStr = $this->pathStr.'/'.$key;
            if (!is_string($key) || !preg_match('/^[0-9a-zA-Z_-]*$/', $key)) {
                $errorMsg = sprintf('Invalid key "%s" at path: %s', $key, $this->pathStr);
                $this->callErrorCallback($errorMsg, ['key' => $key, 'path' => $this->pathStr]);
                if ($this->throwOnError) {
                    throw new ValidationException($errorMsg);
                }
                $accept = false;
            }
            if (!is_array($value) || !array_key_exists('label', $value)) {
                $errorMsg = sprintf('Invalid value at path: %s', $pathStr);
                $this->callErrorCallback($errorMsg, ['value' => $value, 'path' => $pathStr]);
                if ($this->throwOnError) {
                    throw new ValidationException($errorMsg);
                }
                $accept = false;
            }
        }
        return $accept;
    }

    protected function callErrorCallback(string $message, array $context = []): void
    {
        if ($this->errorCallback) {
            ($this->errorCallback)($message, $context);
        }
    }

    public function hasChildren(): bool
    {
        $current = $this->getInnerIterator()->current();
        $hasChildren = false;
        if (is_array($current)) {
            $size = 0;
            foreach ($this->skipKeys as $__sk) {
                if (array_key_exists($__sk, $current)) {
                    $size++;
                }
            }
            $hasChildren = true;
            foreach ($this->requiredKeys as $__rk) {
                if (!array_key_exists($__rk, $current)) {
                    $hasChildren = false;
                    break;
                }
            }
            $hasChildren = $hasChildren && count($current)>$size;
        }
        return $hasChildren;
    }

    public function getChildren(): ?self
    {
        /** @var self $children */
        $children = parent::getChildren();
        $path = $this->path;
        $path[] = $this->key();
        $children->setPath($path);
        $children->setThrowOnError($this->throwOnError);
        $children->setErrorCallback($this->errorCallback);
        return $children;
    }

    public function setThrowOnError(bool $throwOnError): self
    {
        $this->throwOnError = $throwOnError;
        return $this;
    }

    public function setPath(array $path): self
    {
        $this->path = $path;
        $this->pathStr = implode('/', $this->path);
        return $this;
    }

    /**
     * @param (\Closure(string,array):void)|null $errorCallback
     * @return self
     */
    public function setErrorCallback(?\Closure $errorCallback): self
    {
        $this->errorCallback = $errorCallback;
        return $this;
    }
}
