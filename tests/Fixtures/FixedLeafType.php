<?php

namespace Wexample\PhpBehavior\Tests\Fixtures;

use Wexample\PhpBehavior\Interface\BehaviorLeafTypeInterface;

/** A leaf answering what its settings say (behavior_cases.json, `leaves`). */
final class FixedLeafType implements BehaviorLeafTypeInterface
{
    public function settingsIssues(array $settings): array
    {
        return in_array($settings['status'] ?? null, ['success', 'failure', 'running'], true) ? [] : ['Its status is success, failure or running.'];
    }
}
