<?php

namespace Wexample\PhpBehavior\Class;

use Wexample\PhpBehavior\Interface\BehaviorLeafTypeInterface;

/**
 * What an application's trees may be made of beyond the composites: its leaf
 * types, by name, and its named trees — each one a subtree may stand for.
 */
final readonly class BehaviorCatalog
{
    /**
     * @param array<string, BehaviorLeafTypeInterface> $leaves
     * @param array<string, BehaviorTree>              $trees
     */
    public function __construct(
        public array $leaves = [],
        public array $trees = [],
    ) {
    }
}
