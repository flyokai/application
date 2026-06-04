<?php

namespace Flyokai\Application\Acl\Resource;

use CuyZ\Valinor\Mapper\MappingError;
use CuyZ\Valinor\MapperBuilder;
use Flyokai\Application\Acl\Resource\Input\RecursiveFilterIterator;
use Flyokai\Application\Acl\Resource\Input\RecursiveIteratorIterator;

class Input
{
    protected ?Tree $tree=null;

    /**
     * @param array<string, array{id?: string, label: string, ...array} $resources
     */
    public function __construct(
        protected array         $resources,
        protected MapperBuilder $mapperBuilder = new MapperBuilder,
    )
    {
    }

    /**
     * @return Tree
     *
     * @throws MappingError
     */
    public function getResourceTree(): Tree
    {
        if ($this->tree === null) {
            $innerIterator = new RecursiveFilterIterator(
                new \RecursiveArrayIterator($this->resources)
            );
            $treeBuilder = new RecursiveIteratorIterator($innerIterator);
            $data = [
                'id' => 'root',
                'label' => 'Root',
                'children' => $treeBuilder->getTree()
            ];
            $rootNode = $this->mapperBuilder
                ->allowPermissiveTypes()
                ->mapper()
                ->map(
                    TreeNode::class,
                    $data
                );
            $this->tree = new Tree($rootNode);
        }
        return $this->tree;
    }

}
