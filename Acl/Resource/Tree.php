<?php

namespace Flyokai\Application\Acl\Resource;

class Tree
{
    public function __construct(
        public readonly TreeNode $root
    ) {
    }
}
