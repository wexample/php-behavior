<?php

namespace Wexample\PhpBehavior\Helper;

use Wexample\PhpBehavior\Class\BehaviorCatalog;
use Wexample\PhpBehavior\Class\BehaviorDecorator;
use Wexample\PhpBehavior\Class\BehaviorNode;
use Wexample\PhpBehavior\Class\BehaviorTree;

/**
 * What a tree is made of, read without evaluating it: the same answers as
 * wexample-behavior's `behavior_tree` helpers.
 */
final class BehaviorTreeHelper
{
    /**
     * Every leaf a tree may read, and every decorator — each a leaf type of the
     * catalog —, by the id a trace gives it (a subtree's under its own).
     *
     * @return list<array{0: string, 1: BehaviorNode|BehaviorDecorator}>
     */
    public static function leaves(BehaviorTree $tree, BehaviorCatalog $catalog): array
    {
        $found = [];
        self::collectLeaves($tree->root, $catalog, '', $found);

        return $found;
    }

    /**
     * The leaves whose success alone makes the tree succeed, whatever the
     * others answer: reached from the root through selectors — and sequences of
     * one child — alone, nothing inverted and no decorator on the way.
     *
     * @return list<array{0: string, 1: BehaviorNode}>
     */
    public static function sufficientLeaves(BehaviorTree $tree, BehaviorCatalog $catalog): array
    {
        $found = [];
        self::collectSufficient($tree->root, $catalog, '', $found);

        return $found;
    }

    /**
     * The names of the trees a node reads in place of a subtree, under it or
     * itself — not through them.
     *
     * @return list<string>
     */
    public static function subtreeNames(BehaviorNode $node): array
    {
        if (BehaviorNode::TYPE_SUBTREE === $node->type) {
            return [$node->settings[BehaviorNode::SUBTREE_SETTING]];
        }

        return array_merge([], ...array_map(self::subtreeNames(...), $node->children));
    }

    /**
     * @param list<array{0: string, 1: BehaviorNode|BehaviorDecorator}> $found
     */
    private static function collectLeaves(BehaviorNode $node, BehaviorCatalog $catalog, string $prefix, array &$found): void
    {
        foreach ($node->decorators as $decorator) {
            $found[] = [$prefix.$decorator->id, $decorator];
        }

        if ($node->isComposite()) {
            foreach ($node->children as $child) {
                self::collectLeaves($child, $catalog, $prefix, $found);
            }
        } elseif (BehaviorNode::TYPE_SUBTREE === $node->type) {
            self::collectLeaves($catalog->trees[$node->settings[BehaviorNode::SUBTREE_SETTING]]->root, $catalog, $prefix.$node->id.'/', $found);
        } else {
            $found[] = [$prefix.$node->id, $node];
        }
    }

    /**
     * @param list<array{0: string, 1: BehaviorNode}> $found
     */
    private static function collectSufficient(BehaviorNode $node, BehaviorCatalog $catalog, string $prefix, array &$found): void
    {
        if ($node->decorators || $node->invert) {
            return;
        }

        if (BehaviorNode::TYPE_SELECTOR === $node->type || (BehaviorNode::TYPE_SEQUENCE === $node->type && 1 === count($node->children))) {
            foreach ($node->children as $child) {
                self::collectSufficient($child, $catalog, $prefix, $found);
            }
        } elseif (BehaviorNode::TYPE_SUBTREE === $node->type) {
            self::collectSufficient($catalog->trees[$node->settings[BehaviorNode::SUBTREE_SETTING]]->root, $catalog, $prefix.$node->id.'/', $found);
        } elseif (BehaviorNode::TYPE_SEQUENCE !== $node->type) {
            $found[] = [$prefix.$node->id, $node];
        }
    }
}
