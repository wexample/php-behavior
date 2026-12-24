<?php

namespace Wexample\PhpBehavior\Exception;

use Wexample\PhpBehavior\Class\BehaviorIssue;

/**
 * A tree refused (BehaviorTree::load), with what is wrong with it.
 */
class InvalidBehaviorTreeException extends \InvalidArgumentException
{
    /**
     * @param list<BehaviorIssue> $issues
     */
    public function __construct(
        public readonly array $issues,
    ) {
        parent::__construct(implode('; ', array_map(static fn (BehaviorIssue $issue): string => ('' === $issue->path ? '/' : $issue->path).': '.$issue->message, $issues)));
    }
}
