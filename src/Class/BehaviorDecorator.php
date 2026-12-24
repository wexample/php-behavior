<?php

namespace Wexample\PhpBehavior\Class;

/**
 * A condition set on a node and read before it: a leaf of the catalog, its
 * answer inverted or not. The node is read only once each of its decorators
 * succeeds; the first that does not answers for it.
 */
final readonly class BehaviorDecorator
{
    /**
     * @param array<string, mixed> $settings
     */
    public function __construct(
        public string $id,
        public string $type,
        public array $settings = [],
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
            + ($this->invert ? ['invert' => true] : []);
    }
}
