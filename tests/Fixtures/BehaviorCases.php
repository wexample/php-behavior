<?php

namespace Wexample\PhpBehavior\Tests\Fixtures;

use Wexample\PhpBehavior\Class\BehaviorCatalog;
use Wexample\PhpBehavior\Class\BehaviorTree;
use Wexample\PhpBehavior\Class\BehaviorValidator;

/**
 * The cases every implementation plays (behavior_cases.json, the same file as
 * wexample-behavior's), read as JSON is — objects apart from lists —, and the
 * catalog they are written with.
 */
final class BehaviorCases
{
    public static function all(): \stdClass
    {
        return json_decode(file_get_contents(__DIR__.'/behavior_cases.json'), flags: JSON_THROW_ON_ERROR);
    }

    public static function catalog(): BehaviorCatalog
    {
        $trees = [];

        foreach (get_object_vars(self::all()->trees) as $name => $tree) {
            $trees[$name] = BehaviorTree::fromArray(BehaviorValidator::asArray($tree));
        }

        return new BehaviorCatalog(['fixed' => new FixedLeafType(), 'read' => new ReadLeafType()], $trees);
    }
}
