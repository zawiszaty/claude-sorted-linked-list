# High-Level Design: SortedLinkedList PHP Library

**Package**: `zawiszaty/claude-sorted-linked-list`  
**Namespace**: `Zawiszaty\ClaudeSortedLinkedList`  
**PHP minimum**: 8.5  
**Full specification**: [`requirements.md`](./requirements.md)

---

## 1. Overview

This library provides a `SortedLinkedList` data structure that maintains ascending order at all times using a singly-linked list of node objects. It is not array-based and does not call `sort()` or `usort()` internally — order is maintained incrementally during each insertion.

Each list instance is bound to a single value type (`int` or `string`) at construction. Mixing types is forbidden and enforced with exceptions.

### Key constraints

- Elements always stored in ascending order (numeric for `int`, lexicographical for `string`).
- Pure linked-list implementation: each value lives in a `Node` object with a `next` pointer.
- Strict type safety: `declare(strict_types=1)` everywhere, no silent coercion.
- Public API implements `Countable` and `IteratorAggregate`.
- Custom comparator supported at construction time.

---

## 2. Directory Structure

```
zawiszaty/claude-sorted-linked-list/
├── src/
│   ├── SortedLinkedList.php          # Main public class
│   ├── ListType.php                  # Enum: Int | String
│   ├── Node.php                      # @internal linked list node
│   ├── Comparator/
│   │   ├── ComparatorInterface.php   # Contract for comparators
│   │   └── DefaultComparator.php     # Spaceship-operator implementation
│   └── Exception/
│       ├── InvalidTypeException.php      # Wrong type inserted
│       ├── IndexOutOfBoundsException.php # get()/removeAt() out of range
│       └── EmptyListException.php        # first()/last() on empty list
├── tests/
│   └── SortedLinkedListTest.php
├── .github/
│   └── workflows/
│       └── ci.yml
├── composer.json
├── phpstan.neon
├── psalm.xml
├── .php-cs-fixer.php
├── infection.json
├── CLAUDE.md
├── HLD.md
└── requirements.md
```

---

## 3. Class Design

### 3.1 `SortedLinkedList`

The single entry point for library consumers.

```php
<?php
declare(strict_types=1);

namespace Zawiszaty\ClaudeSortedLinkedList;

use Countable;
use IteratorAggregate;
use Traversable;
use Zawiszaty\ClaudeSortedLinkedList\Comparator\ComparatorInterface;
use Zawiszaty\ClaudeSortedLinkedList\Comparator\DefaultComparator;
use Zawiszaty\ClaudeSortedLinkedList\Exception\EmptyListException;
use Zawiszaty\ClaudeSortedLinkedList\Exception\IndexOutOfBoundsException;
use Zawiszaty\ClaudeSortedLinkedList\Exception\InvalidTypeException;

/**
 * @template T of int|string
 * @implements IteratorAggregate<int, T>
 */
final class SortedLinkedList implements Countable, IteratorAggregate
{
    private ?Node $head = null;
    private int $size = 0;
    private readonly ListType $type;
    private readonly ComparatorInterface $comparator;

    public function __construct(ListType $type, ?ComparatorInterface $comparator = null)

    /** @param T $value */
    public function add(int|string $value): void

    /** @param iterable<T> $values */
    public function addAll(iterable $values): void

    /** @param T $value */
    public function remove(int|string $value): bool

    /** @param T $value */
    public function removeAll(int|string $value): int

    public function removeAt(int $index): void

    /** @param T $value */
    public function contains(int|string $value): bool

    public function count(): int

    public function isEmpty(): bool

    /** @return T */
    public function get(int $index): int|string

    /** @return T */
    public function first(): int|string

    /** @return T */
    public function last(): int|string

    /** @return list<T> */
    public function toArray(): array

    /** @return Traversable<int, T> */
    public function getIterator(): Traversable

    public function __toString(): string
}
```

**Internal state:**

| Property      | Type                   | Purpose                              |
|---------------|------------------------|--------------------------------------|
| `$head`       | `?Node`                | First node; `null` when list is empty |
| `$size`       | `int`                  | Cached element count (O(1) `count()`) |
| `$type`       | `ListType`             | Type bound at construction            |
| `$comparator` | `ComparatorInterface`  | Injected or defaulted on construction |

---

### 3.2 `ListType` (enum)

```php
<?php
declare(strict_types=1);

namespace Zawiszaty\ClaudeSortedLinkedList;

enum ListType
{
    case Int;
    case String;

    public function validate(mixed $value): bool;
    // is_int($value) for Int, is_string($value) for String
}
```

`validate()` uses `is_int()` / `is_string()` — no coercion, no `ctype_*`, no casting.

---

### 3.3 `Node` (internal)

```php
<?php
declare(strict_types=1);

namespace Zawiszaty\ClaudeSortedLinkedList;

/** @internal */
final class Node
{
    public function __construct(
        public readonly int|string $value,
        public ?Node $next = null,
    ) {}
}
```

- `$value` is `readonly` — values are never mutated after creation.
- `$next` is **mutable** — pointer splicing requires reassigning `next` during insert and remove.
- Annotated `@internal`; never leaked through the public API.

---

### 3.4 `ComparatorInterface`

```php
<?php
declare(strict_types=1);

namespace Zawiszaty\ClaudeSortedLinkedList\Comparator;

interface ComparatorInterface
{
    /**
     * Returns: < 0 if $a < $b, 0 if $a == $b, > 0 if $a > $b
     */
    public function compare(int|string $a, int|string $b): int;
}
```

Contract mirrors C++ comparator semantics. Must be consistent and transitive.

---

### 3.5 `DefaultComparator`

```php
<?php
declare(strict_types=1);

namespace Zawiszaty\ClaudeSortedLinkedList\Comparator;

final class DefaultComparator implements ComparatorInterface
{
    public function compare(int|string $a, int|string $b): int
    {
        return $a <=> $b;
    }
}
```

The spaceship operator handles both `int` (numeric) and `string` (lexicographical) comparisons correctly. Used when no custom comparator is passed to the constructor.

---

### 3.6 Exception Hierarchy

```
\InvalidArgumentException
  └── InvalidTypeException
        Thrown by: add(), addAll()
        When: value type does not match the list's ListType

\OutOfRangeException
  └── IndexOutOfBoundsException
        Thrown by: get(), removeAt()
        When: index < 0 or index >= count()

\UnderflowException
  └── EmptyListException
        Thrown by: first(), last()
        When: the list contains no elements
```

All exception classes carry a descriptive message. No custom error codes are defined in v1.

---

## 4. Algorithmic Design

### 4.1 Insertion (`add`)

```
1. Validate value type against ListType → throw InvalidTypeException if invalid.
2. Create new Node($value).
3. Traverse from head:
   - If head is null OR comparator->compare(value, head->value) <= 0:
       Insert before head (new node becomes head).
   - Else walk $prev / $current until $current is null
     OR comparator->compare(value, $current->value) <= 0.
       Insert between $prev and $current.
4. Increment $size.
```

**Duplicate rule**: inserting before the first node that is **strictly greater** (`> 0`) means equal values are inserted _after_ existing equals, satisfying the stable duplicate requirement.

Time: **O(n)** — worst case traverses the full list.

---

### 4.2 `addAll` — Transactional Behaviour

```
1. Collect all values from the iterable into a temporary array.
2. Validate every element via ListType::validate() — full pass.
   If any element fails → throw InvalidTypeException (no insertions performed).
3. Call add() for each element in the temporary array.
```

No partial insertion is possible: validation is separated from mutation.

---

### 4.3 Removal (`remove`, `removeAll`, `removeAt`)

**`remove(value)`** — removes first occurrence:
```
Traverse with $prev/$current tracking.
When comparator->compare(current->value, value) == 0:
  splice out $current, decrement $size, return true.
If list exhausted without match: return false.
```

**`removeAll(value)`** — removes all occurrences in a single pass:
```
Same traversal; continue after each match instead of returning.
Return count of removals.
```

**`removeAt(index)`** — removes by sorted position:
```
Validate 0 <= index < size → throw IndexOutOfBoundsException.
Walk to position index with counter.
Splice out the node, decrement $size.
```

---

### 4.4 Query Operations

| Method        | Behaviour                                                              |
|---------------|------------------------------------------------------------------------|
| `contains(v)` | Traverse; return `true` on first match, `false` if exhausted          |
| `get(i)`      | Validate index; traverse to position `i`; return value                |
| `first()`     | Return `$head->value`; throw `EmptyListException` if `$head === null` |
| `last()`      | Traverse to last node; throw `EmptyListException` if empty            |
| `count()`     | Return `$this->size` (O(1) — maintained as a counter)                 |
| `isEmpty()`   | Return `$this->size === 0`                                             |

---

### 4.5 Iteration and Export

**`toArray()`** — full traversal, collects values into a plain PHP array:
```
$result = [];
$current = $this->head;
while ($current !== null) {
    $result[] = $current->value;
    $current = $current->next;
}
return $result;
```

**`getIterator()`** — delegates to `ArrayIterator`:
```php
return new \ArrayIterator($this->toArray());
```

**`__toString()`**:
```php
return '[' . implode(', ', $this->toArray()) . ']';
// Examples: "[1, 2, 3]" or "[apple, banana, cherry]" or "[]"
```

---

## 5. Complexity Summary

| Operation     | Time  | Notes                                   |
|---------------|-------|-----------------------------------------|
| `add()`       | O(n)  | Traverse to insertion point             |
| `addAll(k)`   | O(kn) | k elements × O(n) insert each          |
| `remove()`    | O(n)  | Traverse to first match                 |
| `removeAll()` | O(n)  | Single pass                             |
| `removeAt()`  | O(n)  | Traverse to index                       |
| `contains()`  | O(n)  | Traverse to find                        |
| `get()`       | O(n)  | Traverse to index                       |
| `first()`     | O(1)  | Head pointer dereference                |
| `last()`      | O(n)  | Traverse to tail (no tail pointer)      |
| `count()`     | O(1)  | Cached counter                          |
| `toArray()`   | O(n)  | Full traversal                          |
| Memory        | O(n)  | One `Node` object per element           |

---

## 6. Static Analysis Configuration

### PHPStan (`phpstan.neon`)

```neon
includes:
    - vendor/phpstan/phpstan-strict-rules/rules.neon

parameters:
    level: max
    paths:
        - src
    checkMissingIterableValueType: true
    checkGenericClassInNonGenericObjectType: true
    strictRules:
        allRules: true
```

### Psalm (`psalm.xml`)

```xml
<?xml version="1.0"?>
<psalm errorLevel="1"
       strictBinaryOperands="true"
       allowCoercionFromStringToInt="false"
       xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance"
       xsi:noNamespaceSchemaLocation="vendor/vimeo/psalm/config.xsd">
    <projectFiles>
        <directory name="src"/>
        <ignoreFiles>
            <directory name="vendor"/>
        </ignoreFiles>
    </projectFiles>
</psalm>
```

Both tools must report **zero errors**.

---

## 7. Code Style

**PHP-CS-Fixer** enforces PSR-12 / PER rules. Configuration in `.php-cs-fixer.php`:

- `@PSR12` + `@PER-CS` rule sets
- `declare_strict_types` fixer enabled
- Trailing commas in multi-line arrays and argument lists

---

## 8. CI Pipeline (GitHub Actions)

File: `.github/workflows/ci.yml`  
Triggers: `push`, `pull_request`

```yaml
strategy:
  matrix:
    php: ['8.5']   # extend when new PHP versions become supported

steps:
  - composer install --no-progress --prefer-dist
  - ./vendor/bin/pest --coverage --min=80
  - ./vendor/bin/phpstan analyse
  - ./vendor/bin/psalm
  - ./vendor/bin/php-cs-fixer fix --dry-run --diff
  - ./vendor/bin/infection --min-msi=80 --min-covered-msi=80
```

Pipeline fails if any step exits non-zero.

---

## 9. Quality Gates

| Gate              | Tool           | Threshold                   |
|-------------------|----------------|-----------------------------|
| Unit tests        | Pest           | All pass                    |
| Code coverage     | Pest + Xdebug  | ≥ 80%                       |
| Static analysis   | PHPStan        | Level max, 0 errors         |
| Static analysis   | Psalm          | Error level 1, 0 errors     |
| Code style        | PHP-CS-Fixer   | PSR-12/PER, 0 violations    |
| Mutation testing  | Infection      | MSI ≥ 80%, Covered MSI ≥ 80% |

---

## 10. Usage Examples

```php
use Zawiszaty\ClaudeSortedLinkedList\ListType;
use Zawiszaty\ClaudeSortedLinkedList\SortedLinkedList;

// Integer list
$intList = new SortedLinkedList(ListType::Int);
$intList->add(5);
$intList->add(1);
$intList->add(3);
echo $intList;           // [1, 3, 5]
echo $intList->count();  // 3

// String list
$strList = new SortedLinkedList(ListType::String);
$strList->addAll(['banana', 'apple', 'cherry']);
echo $strList;           // [apple, banana, cherry]

// Custom comparator (reverse order)
use Zawiszaty\ClaudeSortedLinkedList\Comparator\ComparatorInterface;

$reverseComparator = new class implements ComparatorInterface {
    public function compare(int|string $a, int|string $b): int
    {
        return $b <=> $a;
    }
};

$reversed = new SortedLinkedList(ListType::Int, $reverseComparator);
$reversed->add(1);
$reversed->add(3);
$reversed->add(2);
echo $reversed;          // [3, 2, 1]

// Type enforcement
$intList->add('hello'); // throws InvalidTypeException

// Out-of-bounds
$intList->get(99);      // throws IndexOutOfBoundsException

// Empty list access
(new SortedLinkedList(ListType::Int))->first(); // throws EmptyListException
```
