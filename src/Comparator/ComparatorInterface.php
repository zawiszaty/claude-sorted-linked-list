<?php

declare(strict_types=1);

namespace Zawiszaty\ClaudeSortedLinkedList\Comparator;

/**
 * Contract for value comparators used by SortedLinkedList.
 *
 * Implementations MUST be:
 *   - Consistent:  compare($a, $b) always returns the same sign for the same inputs.
 *   - Transitive:  if compare($a, $b) < 0 and compare($b, $c) < 0 then compare($a, $c) < 0.
 *   - Anti-symmetric: compare($a, $b) < 0 implies compare($b, $a) > 0.
 */
interface ComparatorInterface
{
    /**
     * Compare two values.
     *
     * Returns a negative integer when $a < $b,
     * zero when $a == $b,
     * and a positive integer when $a > $b.
     */
    public function compare(int|string $a, int|string $b): int;
}
