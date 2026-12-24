<?php

namespace Wexample\PhpBehavior\Interface;

/**
 * A kind of leaf, as an application defines it: here, what its settings may
 * be — a tree holding settings it refuses is refused. What it answers is read
 * where its trees are evaluated (wexample-behavior, in Python).
 */
interface BehaviorLeafTypeInterface
{
    /**
     * What is wrong with these settings, a sentence each; nothing for settings
     * it takes.
     *
     * @param array<string, mixed> $settings
     *
     * @return list<string>
     */
    public function settingsIssues(array $settings): array;
}
