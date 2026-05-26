# Implementation Plan: SortedLinkedList PHP Library

**Package**: `zawiszaty/claude-sorted-linked-list`  
**Namespace**: `Zawiszaty\ClaudeSortedLinkedList`  
**Reference**: [`HLD.md`](./HLD.md) · [`requirements.md`](./requirements.md)

---

## Phase 0 — Infrastructure Setup (manual, before any /php-implement task)

All config files must exist and `composer install` must succeed before running any implementation task.

### Step 1 — `composer.json`

Create `composer.json` with:

```json
{
    "name": "zawiszaty/claude-sorted-linked-list",
    "description": "A production-quality sorted linked list library for PHP",
    "type": "library",
    "require": {
        "php": "^8.5"
    },
    "require-dev": {
        "pestphp/pest": "^3.0",
        "phpstan/phpstan": "^2.0",
        "phpstan/phpstan-strict-rules": "^2.0",
        "vimeo/psalm": "^6.0",
        "friendsofphp/php-cs-fixer": "^3.0",
        "infection/infection": "^0.29"
    },
    "autoload": {
        "psr-4": {
            "Zawiszaty\\ClaudeSortedLinkedList\\": "src/"
        }
    },
    "autoload-dev": {
        "psr-4": {
            "Tests\\": "tests/"
        }
    },
    "minimum-stability": "stable"
}
```

Then run:
```bash
composer install
./vendor/bin/pest --init
```

---

### Step 2 — `phpstan.neon`

```neon
includes:
    - vendor/phpstan/phpstan-strict-rules/rules.neon

parameters:
    level: max
    paths:
        - src
    checkMissingIterableValueType: true
    checkGenericClassInNonGenericObjectType: true
```

---

### Step 3 — `psalm.xml`

```xml
<?xml version="1.0"?>
<psalm
    errorLevel="1"
    strictBinaryOperands="true"
    allowCoercionFromStringToInt="false"
    findUnusedBaselineEntry="true"
    findUnusedCode="true"
    xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance"
    xsi:noNamespaceSchemaLocation="vendor/vimeo/psalm/config.xsd"
>
    <projectFiles>
        <directory name="src"/>
        <ignoreFiles>
            <directory name="vendor"/>
        </ignoreFiles>
    </projectFiles>
</psalm>
```

---

### Step 4 — `.php-cs-fixer.php`

```php
<?php
declare(strict_types=1);

$finder = PhpCsFixer\Finder::create()
    ->in(__DIR__ . '/src')
    ->in(__DIR__ . '/tests');

return (new PhpCsFixer\Config())
    ->setRules([
        '@PSR12' => true,
        '@PER-CS' => true,
        'declare_strict_types' => true,
        'trailing_comma_in_multiline' => ['elements' => ['arrays', 'arguments', 'parameters']],
        'ordered_imports' => ['sort_algorithm' => 'alpha'],
        'no_unused_imports' => true,
    ])
    ->setFinder($finder);
```

---

### Step 5 — `infection.json`

```json
{
    "$schema": "vendor/infection/infection/resources/schema.json",
    "source": {
        "directories": ["src"]
    },
    "testFramework": "pest",
    "minMsi": 80,
    "minCoveredMsi": 80,
    "logs": {
        "text": "infection.log"
    }
}
```

---

### Step 6 — `.github/workflows/ci.yml`

```yaml
name: CI

on:
  push:
  pull_request:

jobs:
  test:
    name: PHP ${{ matrix.php }}
    runs-on: ubuntu-latest

    strategy:
      fail-fast: false
      matrix:
        php: ['8.5']

    steps:
      - uses: actions/checkout@v4

      - name: Setup PHP
        uses: shivammathur/setup-php@v2
        with:
          php-version: ${{ matrix.php }}
          coverage: xdebug

      - name: Install dependencies
        run: composer install --no-progress --prefer-dist --no-interaction

      - name: Run tests with coverage
        run: ./vendor/bin/pest --coverage --min=80

      - name: PHPStan static analysis
        run: ./vendor/bin/phpstan analyse

      - name: Psalm static analysis
        run: ./vendor/bin/psalm

      - name: Code style check
        run: ./vendor/bin/php-cs-fixer fix --dry-run --diff

      - name: Mutation testing
        run: ./vendor/bin/infection --min-msi=80 --min-covered-msi=80
```

---

## Phase 1 — Foundation types

> Prerequisite: Phase 0 complete.

```
/php-implement Implement two items in namespace Zawiszaty\ClaudeSortedLinkedList (src/).
1. ListType enum (pure enum, no backing type) with cases Int and String, and a method validate(mixed $value): bool — returns true when is_int($value) for Int, or is_string($value) for String. No coercion.
2. Three custom exception classes: InvalidTypeException extends \InvalidArgumentException (thrown when a value of the wrong type is inserted), IndexOutOfBoundsException extends \OutOfRangeException (thrown by get/removeAt when index < 0 or >= count), EmptyListException extends \UnderflowException (thrown by first/last on an empty list). Each carries a descriptive message. See HLD.md §3.2 and §3.6 for full spec.
```

**Files created:**
- `src/ListType.php`
- `src/Exception/InvalidTypeException.php`
- `src/Exception/IndexOutOfBoundsException.php`
- `src/Exception/EmptyListException.php`

---

## Phase 2 — Node and comparator layer

> Prerequisite: Phase 1 complete.

```
/php-implement Implement three items in namespace Zawiszaty\ClaudeSortedLinkedList (src/).
1. Node class: final, @internal, NOT part of the public API. Properties: readonly int|string $value, mutable ?Node $next = null. Constructor promotes both. No other methods.
2. ComparatorInterface (src/Comparator/): single method compare(int|string $a, int|string $b): int. Returns < 0 when a < b, 0 when equal, > 0 when a > b (C++ comparator semantics). Must be consistent and transitive.
3. DefaultComparator implements ComparatorInterface: compare() returns $a <=> $b. Handles both int (numeric) and string (lexicographical) correctly via PHP spaceship operator. See HLD.md §3.3, §3.4, §3.5.
```

**Files created:**
- `src/Node.php`
- `src/Comparator/ComparatorInterface.php`
- `src/Comparator/DefaultComparator.php`

---

## Phase 3 — SortedLinkedList skeleton: constructor, add(), count(), isEmpty()

> Prerequisite: Phases 1–2 complete.

```
/php-implement Implement the SortedLinkedList class (src/SortedLinkedList.php, namespace Zawiszaty\ClaudeSortedLinkedList).
Class signature: final class, implements Countable and IteratorAggregate, Psalm @template T of int|string, @implements IteratorAggregate<int, T>.
Properties: private ?Node $head = null, private int $size = 0, private readonly ListType $type, private readonly ComparatorInterface $comparator.
Constructor: __construct(ListType $type, ?ComparatorInterface $comparator = null) — defaults to DefaultComparator.
Methods to implement now:
- add(int|string $value): void — validate type via ListType::validate(), throw InvalidTypeException on mismatch. Then insert into the sorted linked list: traverse from head, find the first node whose value is strictly greater than the new value (comparator->compare(newValue, node->value) < 0), splice the new Node before it. Equal values are inserted AFTER existing equals (stable duplicate ordering). Increment $size.
- count(): int — return $this->size (O(1)).
- isEmpty(): bool — return $this->size === 0.
See HLD.md §3.1, §4.1 for detailed algorithm.
```

**Files created:**
- `src/SortedLinkedList.php`

---

## Phase 4 — addAll() with transactional validation

> Prerequisite: Phase 3 complete.

```
/php-implement Implement SortedLinkedList::addAll(iterable $values): void in the existing SortedLinkedList class.
Transactional contract (all-or-nothing):
1. Collect all values from the iterable into a temporary array.
2. Validate every element via $this->type->validate() in a full first pass.
3. If any element fails validation, throw InvalidTypeException immediately — no insertions performed, list state unchanged.
4. Only after all elements pass: call $this->add() for each element in the collected array.
The list must remain unmodified if validation fails for even one element. See HLD.md §4.2.
```

**Files modified:**
- `src/SortedLinkedList.php` (adds `addAll()`)

---

## Phase 5 — Query operations: contains(), get(), first(), last()

> Prerequisite: Phase 3 complete.

```
/php-implement Implement four query methods on the existing SortedLinkedList class.
- contains(int|string $value): bool — traverse from head; return true on first node where comparator->compare(node->value, value) === 0; return false if list exhausted.
- get(int $index): int|string — throw IndexOutOfBoundsException if $index < 0 or $index >= $this->size; traverse to position $index (counter from 0); return node value.
- first(): int|string — throw EmptyListException if $this->head === null; return $this->head->value.
- last(): int|string — throw EmptyListException if isEmpty(); traverse to the last node (where node->next === null); return its value.
All return values must carry the @return T Psalm annotation. See HLD.md §4.4.
```

**Files modified:**
- `src/SortedLinkedList.php` (adds `contains()`, `get()`, `first()`, `last()`)

---

## Phase 6 — Removal operations: remove(), removeAll(), removeAt()

> Prerequisite: Phase 5 complete.

```
/php-implement Implement three removal methods on the existing SortedLinkedList class.
- remove(int|string $value): bool — traverse with $prev/$current tracking; when comparator->compare($current->value, $value) === 0, splice $current out (update $prev->next or $this->head), decrement $size, return true. Return false if no match found.
- removeAll(int|string $value): int — single-pass traversal with same $prev/$current tracking; splice every matching node (do not stop after first), decrement $size for each, return total count removed.
- removeAt(int $index): void — throw IndexOutOfBoundsException if $index < 0 or $index >= $this->size; traverse to position $index counting from 0; splice the node at that position; decrement $size.
See HLD.md §4.3.
```

**Files modified:**
- `src/SortedLinkedList.php` (adds `remove()`, `removeAll()`, `removeAt()`)

---

## Phase 7 — Iteration and export: toArray(), getIterator(), __toString()

> Prerequisite: Phase 6 complete.

```
/php-implement Implement three export/iteration methods on the existing SortedLinkedList class to complete the public API.
- toArray(): array (Psalm: list<T>) — traverse from head collecting each node's value into a plain PHP array; return it.
- getIterator(): Traversable (Psalm: Traversable<int, T>) — return new \ArrayIterator($this->toArray()). No custom iterator class needed.
- __toString(): string — return '[' . implode(', ', $this->toArray()) . ']'. Empty list returns '[]'.
After this task the full public API defined in HLD.md §3.1 is complete and all CI quality gates (PHPStan max, Psalm strict, PHP-CS-Fixer, Pest ≥80% coverage, Infection ≥80% MSI) must pass. See HLD.md §4.5.
```

**Files modified:**
- `src/SortedLinkedList.php` (adds `toArray()`, `getIterator()`, `__toString()`)

---

## Definition of Done

A phase is complete when:
- [ ] All Pest tests pass
- [ ] PHPStan reports 0 errors at level max
- [ ] Psalm reports 0 errors at error level 1
- [ ] PHP-CS-Fixer `--dry-run` reports 0 violations
- [ ] Code coverage ≥ 80%
- [ ] Infection MSI ≥ 80% and Covered MSI ≥ 80%
