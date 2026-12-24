<?php

namespace Wexample\PhpBehavior\Class;

/**
 * A node of a tree: a composite holding children read in their order
 * (`sequence`, `selector`), a tree of the catalog read in its place
 * (`subtree`), or a leaf — a type of the catalog, given its settings. Its
 * decorators are read before it; its own answer inverted or not, once read.
 */
final readonly class BehaviorNode
{
    /** Its children in order, as long as each succeeds: what the first not succeeding answered, else a success. */
    final public const string TYPE_SEQUENCE = 'sequence';

    /** Its children in order, as long as each fails: what the first not failing answered, else a failure. */
    final public const string TYPE_SELECTOR = 'selector';

    /** A tree of the catalog read in its place, by its name (`settings.tree`). */
    final public const string TYPE_SUBTREE = 'subtree';

    final public const array COMPOSITE_TYPES = [self::TYPE_SEQUENCE, self::TYPE_SELECTOR];

    /** The setting naming the tree a subtree stands for. */
    final public const string SUBTREE_SETTING = 'tree';

    /**
     * @param array<string, mixed>    $settings
     * @param list<BehaviorNode>      $children
     * @param list<BehaviorDecorator> $decorators
     */
    public function __construct(
        public string $id,
        public string $type,
        public array $settings = [],
        public array $children = [],
        public array $decorators = [],
        public bool $invert = false,
        public ?string $label = null,
    ) {
    }

    /**
     * As a tree writes it, checked first (BehaviorValidator).
     *
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            $data['id'],
            $data['type'],
            $data['settings'] ?? [],
            array_map(self::fromArray(...), $data['children'] ?? []),
            array_map(BehaviorDecorator::fromArray(...), $data['decorators'] ?? []),
            $data['invert'] ?? false,
            $data['label'] ?? null,
        );
    }

    /**
     * As a tree writes it: what it holds beyond its defaults.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return ['id' => $this->id, 'type' => $this->type]
            + (null !== $this->label ? ['label' => $this->label] : [])
            + ($this->settings ? ['settings' => $this->settings] : [])
            + ($this->invert ? ['invert' => true] : [])
            + ($this->decorators ? ['decorators' => array_map(static fn (BehaviorDecorator $decorator): array => $decorator->toArray(), $this->decorators)] : [])
            + ($this->children ? ['children' => array_map(static fn (BehaviorNode $child): array => $child->toArray(), $this->children)] : []);
    }

    public function isComposite(): bool
    {
        return in_array($this->type, self::COMPOSITE_TYPES, true);
    }
}
