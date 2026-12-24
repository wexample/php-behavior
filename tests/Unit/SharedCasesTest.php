<?php

namespace Wexample\PhpBehavior\Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Wexample\PhpBehavior\Class\BehaviorIssue;
use Wexample\PhpBehavior\Class\BehaviorValidator;
use Wexample\PhpBehavior\Tests\Fixtures\BehaviorCases;

/**
 * The cases wexample-behavior plays too: the same issues, by code and path,
 * for the same trees.
 */
class SharedCasesTest extends TestCase
{
    /**
     * @return iterable<string, array{\stdClass}>
     */
    public static function provideValidationCases(): iterable
    {
        foreach (BehaviorCases::all()->validation as $case) {
            yield $case->name => [$case];
        }
    }

    #[DataProvider('provideValidationCases')]
    public function testATreeIsRefusedForWhatIsWrongWithIt(\stdClass $case): void
    {
        $issues = (new BehaviorValidator(BehaviorCases::catalog(), strict: true))->issues($case->tree, $case->as ?? null);

        $this->assertSame(
            array_map(static fn (\stdClass $issue): array => ['code' => $issue->code, 'path' => $issue->path], $case->issues),
            array_map(static fn (BehaviorIssue $issue): array => ['code' => $issue->code, 'path' => $issue->path], $issues),
        );
        $this->assertNotContains('', array_map(static fn (BehaviorIssue $issue): string => $issue->message, $issues));
    }
}
