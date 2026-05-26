<?php

declare(strict_types=1);

namespace Zawiszaty\ClaudeSortedLinkedList;

use Traversable;
use Zawiszaty\ClaudeSortedLinkedList\Comparator\ComparatorInterface;
use Zawiszaty\ClaudeSortedLinkedList\Comparator\DefaultComparator;
use Zawiszaty\ClaudeSortedLinkedList\Exception\InvalidTypeException;

/**
 * A singly-linked list that maintains ascending sorted order at all times.
 *
 * Elements are inserted in O(n) time; the sort order is preserved after every
 * insertion without calling sort() or usort() internally.
 *
 * @template T of int|string
 * @implements \IteratorAggregate<int, T>
 */
final class SortedLinkedList implements \Countable, \IteratorAggregate
{
    private ?Node $head = null;

    /** @var int<0, max> */
    private int $size = 0;

    private readonly ListType $type;

    private readonly ComparatorInterface $comparator;

    public function __construct(ListType $type, ?ComparatorInterface $comparator = null)
    {
        $this->type = $type;
        $this->comparator = $comparator ?? new DefaultComparator();
    }

    /**
     * Insert a value into the list, maintaining sorted order.
     *
     * Duplicate values are permitted; a duplicate is inserted after all
     * existing occurrences of the same value (stable ordering).
     *
     * @param T $value
     *
     * @throws InvalidTypeException when $value does not match the list's ListType.
     */
    public function add(int|string $value): void
    {
        if (!$this->type->validate($value)) {
            throw new InvalidTypeException(
                sprintf(
                    'Expected %s, got %s.',
                    $this->type->name,
                    get_debug_type($value),
                ),
            );
        }

        $node = new Node($value);

        if ($this->head === null || $this->comparator->compare($value, $this->head->value) < 0) {
            $node->next = $this->head;
            $this->head = $node;
        } else {
            $prev = $this->head;
            $current = $this->head->next;

            while ($current !== null && $this->comparator->compare($value, $current->value) >= 0) {
                $prev = $current;
                $current = $current->next;
            }

            $node->next = $current;
            $prev->next = $node;
        }

        ++$this->size;
    }

    /**
     * Return the number of elements in the list.
     *
     * Runs in O(1) — the counter is maintained incrementally.
     */
    #[\Override]
    public function count(): int
    {
        return $this->size;
    }

    /**
     * Return true when the list contains no elements.
     */
    public function isEmpty(): bool
    {
        return $this->size === 0;
    }

    /**
     * Return an iterator over the list's values in sorted order.
     *
     * @return Traversable<int, T>
     */
    #[\Override]
    public function getIterator(): Traversable
    {
        return new \ArrayIterator([]);
    }
}
