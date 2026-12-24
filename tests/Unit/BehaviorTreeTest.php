<?php

namespace Wexample\PhpBehavior\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Wexample\PhpBehavior\Class\BehaviorTree;
use Wexample\PhpBehavior\Class\BehaviorValidator;
use Wexample\PhpBehavior\Exception\InvalidBehaviorTreeException;
use Wexample\PhpBehavior\Helper\BehaviorTreeHelper;
use Wexample\PhpBehavior\Tests\Fixtures\BehaviorCases;

/**
 * A tree as written and read again, refused with its issues, and asked which
 * leaves it reads and which settle it alone — as wexample-behavior answers.
 */
class BehaviorTreeTest extends TestCase
{
    private const string WRITTEN = '{"root": {"id": "r", "type": "selector", "label": "Any way in", "children": [
        {"id": "a", "type": "fixed", "settings": {"status": "success"}, "decorators": [{"id": "d", "type": "read", "settings": {"key": "exposure", "at_least": 0.15}, "invert": true}]},
        {"id": "s", "type": "subtree", "settings": {"tree": "guards"}},
        {"id": "q", "type": "sequence", "invert": true, "children": [{"id": "b", "type": "fixed", "settings": {"status": "failure"}}]}
    ]}}';

    public function testATreeIsWrittenAgainAsItWasRead(): void
    {
        $decoded = json_decode(self::WRITTEN, flags: JSON_THROW_ON_ERROR);

        $this->assertSame(BehaviorValidator::asArray($decoded), BehaviorTree::load($decoded, BehaviorCases::catalog())->toArray());
    }

    public function testATreeKeptAsArraysIsReadAlike(): void
    {
        $tree = json_decode(self::WRITTEN, true, flags: JSON_THROW_ON_ERROR);

        $this->assertSame([], (new BehaviorValidator(BehaviorCases::catalog()))->issues($tree));
        $this->assertSame($tree, BehaviorTree::load($tree, BehaviorCases::catalog())->toArray());
    }

    public function testATreeRefusedSaysEveryIssue(): void
    {
        try {
            BehaviorTree::load(['root' => ['id' => 'r', 'type' => 'sequence', 'children' => [['id' => 'a', 'type' => 'nope'], ['id' => 'a', 'type' => 'fixed', 'settings' => ['status' => 'maybe']]]]], BehaviorCases::catalog());
            $this->fail('A tree with issues is refused.');
        } catch (InvalidBehaviorTreeException $refused) {
            $this->assertSame(['node_type_unknown', 'node_id_duplicate', 'settings_invalid'], array_map(static fn ($issue): string => $issue->code, $refused->issues));
            $this->assertStringContainsString('/root/children/0', $refused->getMessage());
        }
    }

    public function testEveryLeafAndDecoratorItMayReadIsListed(): void
    {
        $catalog = BehaviorCases::catalog();
        $tree = BehaviorTree::load(json_decode(self::WRITTEN, flags: JSON_THROW_ON_ERROR), $catalog);

        $this->assertSame(
            [['d', 'read'], ['a', 'fixed'], ['s/open', 'fixed'], ['s/calm', 'fixed'], ['b', 'fixed']],
            array_map(static fn (array $leaf): array => [$leaf[0], $leaf[1]->type], BehaviorTreeHelper::leaves($tree, $catalog)),
        );
        $this->assertSame(['guards'], BehaviorTreeHelper::subtreeNames($tree->root));
    }

    public function testTheLeavesSettlingATreeAloneAreFound(): void
    {
        $catalog = BehaviorCases::catalog();
        $tree = BehaviorTree::load(['root' => ['id' => 'p', 'type' => 'selector', 'children' => [
            ['id' => 'a', 'type' => 'fixed', 'settings' => ['status' => 'success'], 'invert' => true],
            ['id' => 'b', 'type' => 'fixed', 'settings' => ['status' => 'success'], 'decorators' => [['id' => 'd', 'type' => 'fixed', 'settings' => ['status' => 'success']]]],
            ['id' => 'c', 'type' => 'fixed', 'settings' => ['status' => 'success']],
            ['id' => 's', 'type' => 'sequence', 'children' => [['id' => 'e', 'type' => 'fixed', 'settings' => ['status' => 'success']], ['id' => 'f', 'type' => 'fixed', 'settings' => ['status' => 'success']]]],
            ['id' => 'u', 'type' => 'subtree', 'settings' => ['tree' => 'loop_a']],
        ]]], $catalog);

        $this->assertSame(['c', 'u/x'], array_map(static fn (array $leaf): string => $leaf[0], BehaviorTreeHelper::sufficientLeaves($tree, $catalog)));
    }
}
