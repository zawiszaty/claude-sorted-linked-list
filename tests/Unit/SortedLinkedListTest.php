<?php

declare(strict_types=1);

use Zawiszaty\ClaudeSortedLinkedList\Comparator\ComparatorInterface;
use Zawiszaty\ClaudeSortedLinkedList\Exception\InvalidTypeException;
use Zawiszaty\ClaudeSortedLinkedList\ListType;
use Zawiszaty\ClaudeSortedLinkedList\SortedLinkedList;

// ---------------------------------------------------------------------------
// Constructor / type binding
// ---------------------------------------------------------------------------

describe('SortedLinkedList — constructor and type binding', function (): void {
    it('accepts add(int) on a ListType::Int list without error', function (): void {
        $list = new SortedLinkedList(ListType::Int);

        // Must not throw
        $list->add(1);

        expect($list->count())->toBe(1);
    });

    it('accepts add(string) on a ListType::String list without error', function (): void {
        $list = new SortedLinkedList(ListType::String);

        $list->add('hello');

        expect($list->count())->toBe(1);
    });

    it('throws InvalidTypeException when adding a string into an Int list', function (): void {
        $list = new SortedLinkedList(ListType::Int);

        expect(fn() => $list->add('not-an-int'))->toThrow(InvalidTypeException::class);
    });

    it('throws InvalidTypeException when adding an int into a String list', function (): void {
        $list = new SortedLinkedList(ListType::String);

        expect(fn() => $list->add(42))->toThrow(InvalidTypeException::class);
    });

    it('uses a custom comparator when injected', function (): void {
        // A reverse comparator that records every call.
        $calls = [];

        $reverseComparator = new class ($calls) implements ComparatorInterface {
            /** @param array<int, array{int|string, int|string}> $calls */
            public function __construct(private array &$calls) {}

            #[\Override]
            public function compare(int|string $a, int|string $b): int
            {
                $this->calls[] = [$a, $b];

                return $b <=> $a; // reverse order
            }
        };

        $list = new SortedLinkedList(ListType::Int, $reverseComparator);
        $list->add(1);
        $list->add(3);
        $list->add(2);

        // The comparator must have been called at least twice (for the 2nd and 3rd insertions).
        expect(count($calls))->toBeGreaterThanOrEqual(2);

        // count() must still reflect all three elements.
        expect($list->count())->toBe(3);
    });
});

// ---------------------------------------------------------------------------
// add() — count and isEmpty
// ---------------------------------------------------------------------------

describe('SortedLinkedList — count() and isEmpty()', function (): void {
    it('has count 0 and is empty on a new list', function (): void {
        $list = new SortedLinkedList(ListType::Int);

        expect($list->count())->toBe(0)
            ->and($list->isEmpty())->toBeTrue();
    });

    it('has count 1 and is not empty after one add', function (): void {
        $list = new SortedLinkedList(ListType::Int);
        $list->add(7);

        expect($list->count())->toBe(1)
            ->and($list->isEmpty())->toBeFalse();
    });

    it('has count 3 after three adds', function (): void {
        $list = new SortedLinkedList(ListType::Int);
        $list->add(10);
        $list->add(5);
        $list->add(20);

        expect($list->count())->toBe(3);
    });

    it('count increments correctly for string values', function (): void {
        $list = new SortedLinkedList(ListType::String);
        $list->add('banana');
        $list->add('apple');

        expect($list->count())->toBe(2)
            ->and($list->isEmpty())->toBeFalse();
    });
});

// ---------------------------------------------------------------------------
// add() — type enforcement stays consistent after successful adds
// ---------------------------------------------------------------------------

describe('SortedLinkedList — type enforcement after successful additions', function (): void {
    it('still rejects a wrong-type value after prior successful adds', function (): void {
        $list = new SortedLinkedList(ListType::Int);
        $list->add(1);
        $list->add(2);

        expect(fn() => $list->add('oops'))->toThrow(InvalidTypeException::class);

        // List must not have grown from the failed add
        expect($list->count())->toBe(2);
    });
});

// ---------------------------------------------------------------------------
// add() — duplicates are accepted
// ---------------------------------------------------------------------------

describe('SortedLinkedList — duplicates', function (): void {
    it('does not throw when the same int is added twice', function (): void {
        $list = new SortedLinkedList(ListType::Int);
        $list->add(5);

        // Must not throw
        $list->add(5);

        expect($list->count())->toBe(2);
    });

    it('does not throw when the same string is added twice', function (): void {
        $list = new SortedLinkedList(ListType::String);
        $list->add('foo');
        $list->add('foo');

        expect($list->count())->toBe(2);
    });

    it('accepts many identical values', function (): void {
        $list = new SortedLinkedList(ListType::Int);

        for ($i = 0; $i < 10; ++$i) {
            $list->add(42);
        }

        expect($list->count())->toBe(10);
    });
});

// ---------------------------------------------------------------------------
// add() — ordering verified via Closure::bind (Phase 3 internal check)
//
// Full toArray()-based assertions are deferred to Phase 7. Here we verify
// correct ordering by reading internal node state through Closure::bind so
// that we can confirm the invariant without exposing a public accessor.
// ---------------------------------------------------------------------------

describe('SortedLinkedList — sorting invariant (internal node inspection)', function (): void {
    /**
     * Extract the list's values in linked-list order by binding a closure to
     * the SortedLinkedList instance and walking the $head chain.
     *
     * @param SortedLinkedList<int|string> $list
     * @return list<int|string>
     */
    $extractValues = static function (SortedLinkedList $list): array {
        $reader = Closure::bind(
            static function (SortedLinkedList $l): array {
                $values = [];
                $current = $l->head;
                while ($current !== null) {
                    $values[] = $current->value;
                    $current = $current->next;
                }

                return $values;
            },
            null,
            SortedLinkedList::class,
        );

        return $reader($list);
    };

    it('single element: list contains exactly that element', function () use ($extractValues): void {
        $list = new SortedLinkedList(ListType::Int);
        $list->add(99);

        expect($extractValues($list))->toBe([99]);
    });

    it('two elements inserted in reverse order are stored ascending', function () use ($extractValues): void {
        $list = new SortedLinkedList(ListType::Int);
        $list->add(3);
        $list->add(1);

        expect($extractValues($list))->toBe([1, 3]);
    });

    it('multiple elements inserted in random order are stored ascending', function () use ($extractValues): void {
        $list = new SortedLinkedList(ListType::Int);

        foreach ([5, 2, 8, 1, 9, 3, 7, 4, 6, 0] as $v) {
            $list->add($v);
        }

        expect($extractValues($list))->toBe([0, 1, 2, 3, 4, 5, 6, 7, 8, 9]);
    });

    it('duplicate values appear after all prior equal values (stable order)', function () use ($extractValues): void {
        $list = new SortedLinkedList(ListType::Int);
        $list->add(2);
        $list->add(1);
        $list->add(2); // second 2 must follow the first 2

        // Both 2s must be present and in insertion order within their group
        expect($extractValues($list))->toBe([1, 2, 2]);
    });

    it('string list is sorted lexicographically', function () use ($extractValues): void {
        $list = new SortedLinkedList(ListType::String);
        $list->add('cherry');
        $list->add('apple');
        $list->add('banana');

        expect($extractValues($list))->toBe(['apple', 'banana', 'cherry']);
    });

    it('inserts at head when the new value is the smallest', function () use ($extractValues): void {
        $list = new SortedLinkedList(ListType::Int);
        $list->add(10);
        $list->add(5);
        $list->add(1);

        expect($extractValues($list))->toBe([1, 5, 10]);
    });

    it('inserts at tail when the new value is the largest', function () use ($extractValues): void {
        $list = new SortedLinkedList(ListType::Int);
        $list->add(1);
        $list->add(5);
        $list->add(10);

        expect($extractValues($list))->toBe([1, 5, 10]);
    });

    it('custom reverse comparator stores values in descending order', function () use ($extractValues): void {
        $reverse = new class implements ComparatorInterface {
            #[\Override]
            public function compare(int|string $a, int|string $b): int
            {
                return $b <=> $a;
            }
        };

        $list = new SortedLinkedList(ListType::Int, $reverse);
        $list->add(1);
        $list->add(3);
        $list->add(2);

        expect($extractValues($list))->toBe([3, 2, 1]);
    });

    it('maintains invariant for 20 ints inserted in descending order', function () use ($extractValues): void {
        $list = new SortedLinkedList(ListType::Int);

        for ($i = 20; $i >= 1; --$i) {
            $list->add($i);
        }

        expect($extractValues($list))->toBe(range(1, 20));
    });

    // -----------------------------------------------------------------------
    // Stable duplicate ordering — custom comparator (gap 1 & 2 closure tests)
    // -----------------------------------------------------------------------

    it('inserts a value equal to the head after the head, not before (stable ordering at head)', function () use ($extractValues): void {
        $byTens = new class implements \Zawiszaty\ClaudeSortedLinkedList\Comparator\ComparatorInterface {
            #[\Override]
            public function compare(int|string $a, int|string $b): int
            {
                return intdiv((int) $a, 10) <=> intdiv((int) $b, 10);
            }
        };

        $list = new SortedLinkedList(ListType::Int, $byTens);
        $list->add(20);
        $list->add(21); // "equal" to 20 under comparator → must land AFTER 20

        // A < → <= mutant on the head-check would swap these, yielding [21, 20].
        expect($extractValues($list))->toBe([20, 21]);
    });

    it('inserts a value equal to a middle node after it, not before (stable ordering in middle)', function () use ($extractValues): void {
        $byTens = new class implements \Zawiszaty\ClaudeSortedLinkedList\Comparator\ComparatorInterface {
            #[\Override]
            public function compare(int|string $a, int|string $b): int
            {
                return intdiv((int) $a, 10) <=> intdiv((int) $b, 10);
            }
        };

        $list = new SortedLinkedList(ListType::Int, $byTens);
        $list->add(10); // group 1
        $list->add(20); // group 2
        $list->add(30); // group 3
        $list->add(21); // group 2 — "equal" to 20 → must land AFTER 20, before 30

        // A >= → > mutant on the loop guard would yield [10, 21, 20, 30].
        expect($extractValues($list))->toBe([10, 20, 21, 30]);
    });

    it('preserves insertion order for three equal-under-comparator values', function () use ($extractValues): void {
        $byTens = new class implements \Zawiszaty\ClaudeSortedLinkedList\Comparator\ComparatorInterface {
            #[\Override]
            public function compare(int|string $a, int|string $b): int
            {
                return intdiv((int) $a, 10) <=> intdiv((int) $b, 10);
            }
        };

        $list = new SortedLinkedList(ListType::Int, $byTens);
        $list->add(20);
        $list->add(21);
        $list->add(22);

        expect($extractValues($list))->toBe([20, 21, 22]);
    });
});

// ---------------------------------------------------------------------------
// addAll()
// ---------------------------------------------------------------------------

describe('addAll', function (): void {
    /**
     * Extract the list's values in linked-list order by binding a closure to
     * the SortedLinkedList instance and walking the $head chain.
     *
     * @param SortedLinkedList<int|string> $list
     * @return list<int|string>
     */
    $extractValues = static function (SortedLinkedList $list): array {
        $reader = Closure::bind(
            static function (SortedLinkedList $l): array {
                $values = [];
                $current = $l->head;
                while ($current !== null) {
                    $values[] = $current->value;
                    $current = $current->next;
                }

                return $values;
            },
            null,
            SortedLinkedList::class,
        );

        return $reader($list);
    };

    // Happy path -----------------------------------------------------------

    it('addAll([]) on an empty list leaves count at 0', function (): void {
        $list = new SortedLinkedList(ListType::Int);
        $list->addAll([]);

        expect($list->count())->toBe(0)
            ->and($list->isEmpty())->toBeTrue();
    });

    it('addAll([3, 1, 2]) on an empty list yields 3 elements in sorted order', function () use ($extractValues): void {
        $list = new SortedLinkedList(ListType::Int);
        $list->addAll([3, 1, 2]);

        expect($list->count())->toBe(3)
            ->and($extractValues($list))->toBe([1, 2, 3]);
    });

    it('addAll([5, 4]) on a non-empty list keeps all elements sorted', function () use ($extractValues): void {
        $list = new SortedLinkedList(ListType::Int);
        $list->add(3);
        $list->addAll([5, 4]);

        expect($list->count())->toBe(3)
            ->and($extractValues($list))->toBe([3, 4, 5]);
    });

    it('addAll works with a generator', function () use ($extractValues): void {
        $list = new SortedLinkedList(ListType::Int);

        $gen = (static function (): \Generator {
            yield 2;
            yield 1;
        })();

        $list->addAll($gen);

        expect($list->count())->toBe(2)
            ->and($extractValues($list))->toBe([1, 2]);
    });

    // Transactional contract -----------------------------------------------

    it('throws InvalidTypeException when an Int list receives a mixed iterable, list count unchanged', function (): void {
        $list = new SortedLinkedList(ListType::Int);

        expect(fn() => $list->addAll([1, 'bad', 3]))->toThrow(InvalidTypeException::class);

        expect($list->count())->toBe(0);
    });

    it('throws InvalidTypeException when the first element is invalid, list count unchanged', function (): void {
        $list = new SortedLinkedList(ListType::Int);

        expect(fn() => $list->addAll(['bad', 2, 3]))->toThrow(InvalidTypeException::class);

        expect($list->count())->toBe(0);
    });

    it('throws InvalidTypeException when only the last element is invalid, list count unchanged', function (): void {
        $list = new SortedLinkedList(ListType::Int);

        expect(fn() => $list->addAll([1, 2, 'bad']))->toThrow(InvalidTypeException::class);

        expect($list->count())->toBe(0);
    });

    it('preserves existing elements unchanged after a failed addAll', function () use ($extractValues): void {
        $list = new SortedLinkedList(ListType::Int);
        $list->add(10);
        $list->add(20);

        expect(fn() => $list->addAll([5, 'bad', 30]))->toThrow(InvalidTypeException::class);

        expect($list->count())->toBe(2)
            ->and($extractValues($list))->toBe([10, 20]);
    });

    // Edge cases -----------------------------------------------------------

    it('addAll with a single valid element behaves like add()', function () use ($extractValues): void {
        $list = new SortedLinkedList(ListType::Int);
        $list->addAll([42]);

        expect($list->count())->toBe(1)
            ->and($extractValues($list))->toBe([42]);
    });

    it('addAll with duplicate values inserts all of them', function () use ($extractValues): void {
        $list = new SortedLinkedList(ListType::Int);
        $list->addAll([5, 5, 5]);

        expect($list->count())->toBe(3)
            ->and($extractValues($list))->toBe([5, 5, 5]);
    });

    it('leaves the internal chain empty after a mid-failure on an empty list', function () use ($extractValues): void {
        $list = new SortedLinkedList(ListType::Int);

        expect(fn() => $list->addAll([1, 2, 'bad']))->toThrow(InvalidTypeException::class);

        expect($extractValues($list))->toBe([]);
    });

    it('accepts an ArrayIterator and sorts its values', function () use ($extractValues): void {
        $list = new SortedLinkedList(ListType::Int);
        $list->addAll(new \ArrayIterator([3, 1, 2]));

        expect($extractValues($list))->toBe([1, 2, 3]);
    });

    it('inserts nothing when a generator yields a bad element after valid ones', function () use ($extractValues): void {
        $list = new SortedLinkedList(ListType::Int);
        $gen = (static function (): \Generator {
            yield 1;
            yield 'bad';
            yield 3;
        })();

        expect(fn() => $list->addAll($gen))->toThrow(InvalidTypeException::class);
        expect($extractValues($list))->toBe([]);
    });
});

// ---------------------------------------------------------------------------
// Implements Countable and IteratorAggregate
// ---------------------------------------------------------------------------

describe('SortedLinkedList — interface compliance', function (): void {
    it('implements Countable', function (): void {
        $list = new SortedLinkedList(ListType::Int);

        expect($list)->toBeInstanceOf(Countable::class);
    });

    it('implements IteratorAggregate', function (): void {
        $list = new SortedLinkedList(ListType::Int);

        expect($list)->toBeInstanceOf(IteratorAggregate::class);
    });

    it('count() is consistent with PHP built-in count()', function (): void {
        $list = new SortedLinkedList(ListType::Int);
        $list->add(1);
        $list->add(2);
        $list->add(3);

        expect(count($list))->toBe(3);
    });
});
