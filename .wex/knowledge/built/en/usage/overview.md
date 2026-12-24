## What it is

Trees of decision in the manner of Unreal Engine's behavior trees, in plain PHP: what an application keeps and checks of them. They are evaluated by `wexample-behavior`, in Python — its documentation says what a tree answers and why; this package reads the same JSON, refuses the same trees, with the same codes.

## The pieces

| Piece | What it is |
|---|---|
| `BehaviorTree`, `BehaviorNode`, `BehaviorDecorator` | A tree as read, from its JSON and back (`fromArray`, `toArray`, `load`) |
| `BehaviorCatalog`, `BehaviorLeafTypeInterface` | What an application's trees are made of: its leaf types by name — here, what settings each takes —, its named trees |
| `BehaviorValidator`, `BehaviorIssue` | Whether a tree may be read, every issue at once, each with its code and a JSON pointer to what is at fault |
| `BehaviorTreeHelper` | What a tree may read (`leaves`), which of its leaves settle it alone (`sufficientLeaves`), the trees it reads in place of its subtrees |
| `BehaviorStatus` | `success`, `failure`, `running`, as a trace says them |

## Checking a tree

```php
$issues = (new BehaviorValidator($catalog, strict: true))->issues(json_decode($json), $name);
$tree = BehaviorTree::load(json_decode($json), $catalog, $name); // InvalidBehaviorTreeException
```

A tree is read as decoded JSON. Strict, as `json_decode()` gives it without being asked for arrays: an object is a `stdClass`, an array a list — what a tree sent by a page is checked as. Not strict, as a JSON column read by Doctrine gives it: an object is an array keyed by name, and an empty array either an empty object or an empty list, as it is expected where it stands.

A tree kept among the catalog's under a name is checked with it: a subtree leading back to it, through others or not, is a cycle.

## Shared cases

`tests/Fixtures/behavior_cases.json` is `wexample-behavior`'s `tests/fixtures/behavior_cases.json`, kept the same: both packages play its validation cases. A rule changed there is changed here, with its cases.
