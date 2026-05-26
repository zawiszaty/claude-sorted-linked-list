<?php

declare(strict_types=1);

namespace Zawiszaty\ClaudeSortedLinkedList\Comparator;

/**
 * Default comparator using PHP's spaceship operator.
 *
 * Handles both int (numeric) and string (lexicographical) comparisons
 * correctly without any type coercion.
 */
final class DefaultComparator implements ComparatorInterface
{
    #[\Override]
    public function compare(int|string $a, int|string $b): int
    {
        return $a <=> $b;
    }
}
