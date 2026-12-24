<?php

namespace Wexample\PhpBehavior\Class;

use Wexample\PhpBehavior\Exception\InvalidBehaviorTreeException;

/**
 * A tree of decision: its root, and every node under it. Written as JSON —
 * `{"root": {…}}` —, the same in every language reading it: evaluated by
 * wexample-behavior, kept and checked here.
 */
final readonly class BehaviorTree
{
    public function __construct(
        public BehaviorNode $root,
    ) {
    }

    /**
     * As written, checked first (BehaviorValidator): `load()` checks it on the way.
     *
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(BehaviorNode::fromArray($data['root']));
    }

    /**
     * As written — decoded JSON, objects as arrays or as `stdClass` —, checked
     * against a catalog: refused with what is wrong with it. Its name, when it
     * is kept among the catalog's trees: a subtree of its own, through others or
     * not, is a cycle.
     *
     * @throws InvalidBehaviorTreeException
     */
    public static function load(mixed $data, BehaviorCatalog $catalog, ?string $name = null): self
    {
        $issues = (new BehaviorValidator($catalog))->issues($data, $name);

        if ($issues) {
            throw new InvalidBehaviorTreeException($issues);
        }

        return self::fromArray(BehaviorValidator::asArray($data));
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return ['root' => $this->root->toArray()];
    }
}
