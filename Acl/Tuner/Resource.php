<?php

namespace Flyokai\Application\Acl\Tuner;

use Flyokai\Application\Acl\Builder\LaminasState;
use Flyokai\Application\Acl\Resource\Input as AclResourceInput;
use Flyokai\Application\Acl\Resource\TreeNode as AclResourceTreeNode;
use Flyokai\Generic\State;
use Flyokai\Generic\Tuner;

/**
 * @implements Tuner<LaminasState>
 */
class Resource implements Tuner
{
    public function __construct(
        protected AclResourceInput $input
    )
    {
    }

    /**
     * @param LaminasState $state
     * @return LaminasState
     */
    public function tune(State $state): LaminasState
    {
        $treeIterator = new \RecursiveIteratorIterator(
            $this->input->getResourceTree()->root,
            \RecursiveIteratorIterator::SELF_FIRST
        );
        /** @var AclResourceTreeNode $node */
        foreach ($treeIterator as $node) {
            $parent = null;
            if (strpos($node->id, ':') !== false) {
                $parent = substr($node->id, 0, strrpos($node->id, ':'));
            }
            $state->acl->addResource($node->id, $parent);
        }
        return $state;
    }
}
