<?php

namespace Wexample\PhpBehavior\Tests\Fixtures;

use Wexample\PhpBehavior\Interface\BehaviorLeafTypeInterface;

/** A leaf succeeding when the context's number under `key` is `at_least` or more (behavior_cases.json, `leaves`). */
final class ReadLeafType implements BehaviorLeafTypeInterface
{
    public function settingsIssues(array $settings): array
    {
        $issues = [];

        if (! is_string($settings['key'] ?? null)) {
            $issues[] = 'Its key is a text.';
        }

        if (! is_int($settings['at_least'] ?? null) && ! is_float($settings['at_least'] ?? null)) {
            $issues[] = 'Its bound is a number.';
        }

        return $issues;
    }
}
