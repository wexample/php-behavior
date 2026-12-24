<?php

namespace Wexample\PhpBehavior\Class;

/**
 * What is wrong with a tree, and where: its code, the JSON pointer of what is
 * at fault in the tree as written (`/root/children/0/settings`), and a
 * sentence saying it. The codes are the same in every language a tree is
 * checked in: the cases every one of them plays are shared.
 */
final readonly class BehaviorIssue
{
    final public const string CODE_TREE_NOT_OBJECT = 'tree_not_object';

    final public const string CODE_ROOT_MISSING = 'root_missing';

    final public const string CODE_KEY_UNKNOWN = 'key_unknown';

    final public const string CODE_NODE_NOT_OBJECT = 'node_not_object';

    final public const string CODE_NODE_ID_MISSING = 'node_id_missing';

    final public const string CODE_NODE_ID_DUPLICATE = 'node_id_duplicate';

    final public const string CODE_NODE_TYPE_MISSING = 'node_type_missing';

    final public const string CODE_NODE_TYPE_UNKNOWN = 'node_type_unknown';

    final public const string CODE_LABEL_NOT_STRING = 'label_not_string';

    final public const string CODE_INVERT_NOT_BOOLEAN = 'invert_not_boolean';

    final public const string CODE_SETTINGS_NOT_OBJECT = 'settings_not_object';

    final public const string CODE_SETTINGS_INVALID = 'settings_invalid';

    final public const string CODE_CHILDREN_NOT_LIST = 'children_not_list';

    final public const string CODE_CHILDREN_NOT_ALLOWED = 'children_not_allowed';

    final public const string CODE_COMPOSITE_EMPTY = 'composite_empty';

    final public const string CODE_DECORATORS_NOT_LIST = 'decorators_not_list';

    final public const string CODE_SUBTREE_UNKNOWN = 'subtree_unknown';

    final public const string CODE_SUBTREE_CYCLE = 'subtree_cycle';

    public function __construct(
        public string $code,
        public string $path,
        public string $message,
    ) {
    }

    /**
     * @return array{code: string, path: string, message: string}
     */
    public function toArray(): array
    {
        return ['code' => $this->code, 'path' => $this->path, 'message' => $this->message];
    }
}
