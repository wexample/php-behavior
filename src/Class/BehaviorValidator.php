<?php

namespace Wexample\PhpBehavior\Class;

use Wexample\PhpBehavior\Helper\BehaviorTreeHelper;

/**
 * Whether a tree, as written, may be read with a catalog: every issue found at
 * once, each with where it stands — a tree is refused on any. Its rules, and
 * their codes, are wexample-behavior's (Python): the cases both play are
 * shared (tests/Fixtures/behavior_cases.json).
 *
 * A tree is read as decoded JSON. Strict (`strict`), as `json_decode()` gives
 * it without being asked for arrays: an object is a `stdClass`, an array a
 * list. Otherwise, as a JSON column read by Doctrine gives it: an object is an
 * array keyed by name, and an empty array either an empty object or an empty
 * list — what is expected where it stands.
 */
final readonly class BehaviorValidator
{
    /** What a tree, a node and a decorator may hold: anything else is a mistake to say, not a key to drop. */
    private const array TREE_KEYS = ['root'];

    private const array NODE_KEYS = ['id', 'type', 'label', 'settings', 'children', 'decorators', 'invert'];

    private const array DECORATOR_KEYS = ['id', 'type', 'label', 'settings', 'invert'];

    public function __construct(
        private BehaviorCatalog $catalog,
        private bool $strict = false,
    ) {
    }

    /**
     * Everything wrong with that tree, nothing for one that may be read. Its
     * name, when it is kept among the catalog's trees: a subtree reaching it
     * again, through others or not, is a cycle.
     *
     * @return list<BehaviorIssue>
     */
    public function issues(mixed $data, ?string $name = null): array
    {
        if (! $this->isObject($data)) {
            return [new BehaviorIssue(BehaviorIssue::CODE_TREE_NOT_OBJECT, '', 'A tree is an object holding its root.')];
        }

        $issues = [];
        $ids = [];
        $this->checkKeys($data, self::TREE_KEYS, '', $issues);
        $root = self::get($data, 'root');

        if (! $this->isObject($root)) {
            $issues[] = new BehaviorIssue(BehaviorIssue::CODE_ROOT_MISSING, '/root', 'A tree holds its root, a node.');

            return $issues;
        }

        $this->checkNode($root, '/root', $ids, $name, $issues);

        return $issues;
    }

    /**
     * A tree as written, its objects as arrays: what the model is built from.
     *
     * @return array<string, mixed>
     */
    public static function asArray(mixed $data): array
    {
        return json_decode(json_encode($data, JSON_THROW_ON_ERROR), true, flags: JSON_THROW_ON_ERROR);
    }

    /**
     * @param array<string, true>  $ids
     * @param list<BehaviorIssue>  $issues
     */
    private function checkNode(mixed $node, string $path, array &$ids, ?string $name, array &$issues): void
    {
        if (! $this->isObject($node)) {
            $issues[] = new BehaviorIssue(BehaviorIssue::CODE_NODE_NOT_OBJECT, $path, 'A node is an object.');

            return;
        }

        $this->checkKeys($node, self::NODE_KEYS, $path, $issues);
        $this->checkCommon($node, $path, $ids, $issues);
        $decorators = self::get($node, 'decorators', []);

        if (! $this->isList($decorators)) {
            $issues[] = new BehaviorIssue(BehaviorIssue::CODE_DECORATORS_NOT_LIST, $path.'/decorators', "A node's decorators are a list.");
        } else {
            foreach ($decorators as $index => $decorator) {
                $this->checkDecorator($decorator, $path.'/decorators/'.$index, $ids, $issues);
            }
        }

        $children = self::get($node, 'children', []);

        if (! $this->isList($children)) {
            $issues[] = new BehaviorIssue(BehaviorIssue::CODE_CHILDREN_NOT_LIST, $path.'/children', "A node's children are a list.");
            $children = [];
        }

        $kind = self::get($node, 'type');

        if (! is_string($kind) || '' === $kind) {
            return;
        }

        if (in_array($kind, BehaviorNode::COMPOSITE_TYPES, true)) {
            if (! $children) {
                $issues[] = new BehaviorIssue(BehaviorIssue::CODE_COMPOSITE_EMPTY, $path, sprintf('A %s holds one child at least.', $kind));
            }

            foreach ($children as $index => $child) {
                $this->checkNode($child, $path.'/children/'.$index, $ids, $name, $issues);
            }

            return;
        }

        if ($children) {
            $issues[] = new BehaviorIssue(BehaviorIssue::CODE_CHILDREN_NOT_ALLOWED, $path.'/children', 'Only a sequence or a selector holds children.');
        }

        if (BehaviorNode::TYPE_SUBTREE === $kind) {
            $this->checkSubtree($node, $path, $name, $issues);
        } elseif (isset($this->catalog->leaves[$kind])) {
            $this->checkSettings($kind, $node, $path, $issues);
        } else {
            $issues[] = new BehaviorIssue(BehaviorIssue::CODE_NODE_TYPE_UNKNOWN, $path, sprintf('No node type « %s ».', $kind));
        }
    }

    /**
     * @param array<string, true> $ids
     * @param list<BehaviorIssue> $issues
     */
    private function checkDecorator(mixed $decorator, string $path, array &$ids, array &$issues): void
    {
        if (! $this->isObject($decorator)) {
            $issues[] = new BehaviorIssue(BehaviorIssue::CODE_NODE_NOT_OBJECT, $path, 'A decorator is an object.');

            return;
        }

        $this->checkKeys($decorator, self::DECORATOR_KEYS, $path, $issues);
        $this->checkCommon($decorator, $path, $ids, $issues);
        $kind = self::get($decorator, 'type');

        if (! is_string($kind) || '' === $kind) {
            return;
        }

        if (isset($this->catalog->leaves[$kind])) {
            $this->checkSettings($kind, $decorator, $path, $issues);
        } else {
            $issues[] = new BehaviorIssue(BehaviorIssue::CODE_NODE_TYPE_UNKNOWN, $path, sprintf('No leaf type « %s » to decorate with.', $kind));
        }
    }

    /**
     * What a node and a decorator hold alike: an id of their own, a type, maybe
     * a label, settings and an inversion.
     *
     * @param array<string, true> $ids
     * @param list<BehaviorIssue> $issues
     */
    private function checkCommon(mixed $node, string $path, array &$ids, array &$issues): void
    {
        $id = self::get($node, 'id');

        if (! is_string($id) || '' === $id) {
            $issues[] = new BehaviorIssue(BehaviorIssue::CODE_NODE_ID_MISSING, $path, 'Every node has an id.');
        } elseif (isset($ids[$id])) {
            $issues[] = new BehaviorIssue(BehaviorIssue::CODE_NODE_ID_DUPLICATE, $path, sprintf('The id « %s » is another node\'s.', $id));
        } else {
            $ids[$id] = true;
        }

        $kind = self::get($node, 'type');

        if (! is_string($kind) || '' === $kind) {
            $issues[] = new BehaviorIssue(BehaviorIssue::CODE_NODE_TYPE_MISSING, $path, 'Every node has a type.');
        }

        if (self::has($node, 'label') && ! is_string(self::get($node, 'label'))) {
            $issues[] = new BehaviorIssue(BehaviorIssue::CODE_LABEL_NOT_STRING, $path.'/label', 'A label is a text.');
        }

        if (self::has($node, 'invert') && ! is_bool(self::get($node, 'invert'))) {
            $issues[] = new BehaviorIssue(BehaviorIssue::CODE_INVERT_NOT_BOOLEAN, $path.'/invert', 'An inversion is true or false.');
        }

        if (self::has($node, 'settings') && ! $this->isObject(self::get($node, 'settings'))) {
            $issues[] = new BehaviorIssue(BehaviorIssue::CODE_SETTINGS_NOT_OBJECT, $path.'/settings', 'Settings are an object.');
        }
    }

    /**
     * @param list<BehaviorIssue> $issues
     */
    private function checkSettings(string $kind, mixed $node, string $path, array &$issues): void
    {
        $settings = self::get($node, 'settings', []);

        if (! $this->isObject($settings)) {
            return;
        }

        foreach ($this->catalog->leaves[$kind]->settingsIssues(self::asArray($settings)) as $message) {
            $issues[] = new BehaviorIssue(BehaviorIssue::CODE_SETTINGS_INVALID, $path.'/settings', $message);
        }
    }

    /**
     * @param list<BehaviorIssue> $issues
     */
    private function checkSubtree(mixed $node, string $path, ?string $name, array &$issues): void
    {
        $settings = self::get($node, 'settings', []);
        $tree = $this->isObject($settings) ? self::get($settings, BehaviorNode::SUBTREE_SETTING) : null;
        $where = $path.'/settings/'.BehaviorNode::SUBTREE_SETTING;

        if (! is_string($tree) || ! isset($this->catalog->trees[$tree])) {
            $issues[] = new BehaviorIssue(BehaviorIssue::CODE_SUBTREE_UNKNOWN, $where, sprintf('No tree « %s » to read in its place.', is_string($tree) ? $tree : ''));
        } elseif (null !== $name && $this->reaches($tree, $name, [])) {
            $issues[] = new BehaviorIssue(BehaviorIssue::CODE_SUBTREE_CYCLE, $where, sprintf('The tree « %s » leads back to « %s ».', $tree, $name));
        }
    }

    /**
     * Whether that tree is that name, or reads it through its subtrees.
     *
     * @param array<string, true> $seen
     */
    private function reaches(string $tree, string $name, array $seen): bool
    {
        if ($tree === $name) {
            return true;
        }

        $seen[$tree] = true;

        foreach (BehaviorTreeHelper::subtreeNames($this->catalog->trees[$tree]->root) as $inner) {
            if (! isset($seen[$inner]) && $this->reaches($inner, $name, $seen)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param list<string>        $allowed
     * @param list<BehaviorIssue> $issues
     */
    private function checkKeys(mixed $data, array $allowed, string $path, array &$issues): void
    {
        foreach (array_keys(is_array($data) ? $data : get_object_vars($data)) as $key) {
            if (! in_array((string) $key, $allowed, true)) {
                $issues[] = new BehaviorIssue(BehaviorIssue::CODE_KEY_UNKNOWN, $path.'/'.$key, sprintf('Nothing is read from « %s ».', $key));
            }
        }
    }

    /** A JSON object: a `stdClass`; not strict, an array keyed by name too — an empty one as well. */
    private function isObject(mixed $value): bool
    {
        return $value instanceof \stdClass || (! $this->strict && is_array($value) && ([] === $value || ! array_is_list($value)));
    }

    /** A JSON list: an array keyed from 0 — an empty one too. */
    private function isList(mixed $value): bool
    {
        return is_array($value) && array_is_list($value);
    }

    private static function has(mixed $object, string $key): bool
    {
        return is_array($object) ? array_key_exists($key, $object) : property_exists($object, $key);
    }

    private static function get(mixed $object, string $key, mixed $default = null): mixed
    {
        return self::has($object, $key) ? (is_array($object) ? $object[$key] : $object->{$key}) : $default;
    }
}
