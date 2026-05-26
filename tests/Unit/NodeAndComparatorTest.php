<?php

declare(strict_types=1);

use Zawiszaty\ClaudeSortedLinkedList\Comparator\ComparatorInterface;
use Zawiszaty\ClaudeSortedLinkedList\Comparator\DefaultComparator;
use Zawiszaty\ClaudeSortedLinkedList\Node;

describe('Node', function (): void {
    it('can be constructed with an int value', function (): void {
        $node = new Node(42);

        expect($node->value)->toBe(42);
    });

    it('can be constructed with a string value', function (): void {
        $node = new Node('hello');

        expect($node->value)->toBe('hello');
    });

    it('has $next defaulting to null', function (): void {
        $node = new Node(1);

        expect($node->next)->toBeNull();
    });

    it('allows $next to be assigned another Node', function (): void {
        $first = new Node(1);
        $second = new Node(2);

        $first->next = $second;

        expect($first->next)->toBe($second);
        expect($first->next->value)->toBe(2);
    });

    it('throws an Error when attempting to reassign the readonly $value property', function (): void {
        $node = new Node(99);

        expect(fn() => ($node->value = 0))->toThrow(\Error::class);
    });
});

describe('DefaultComparator', function (): void {
    it('implements ComparatorInterface', function (): void {
        expect(new DefaultComparator())->toBeInstanceOf(ComparatorInterface::class);
    });

    it('returns a negative integer for compare(1, 2)', function (): void {
        expect((new DefaultComparator())->compare(1, 2))->toBeLessThan(0);
    });

    it('returns a positive integer for compare(2, 1)', function (): void {
        expect((new DefaultComparator())->compare(2, 1))->toBeGreaterThan(0);
    });

    it('returns zero for compare(1, 1)', function (): void {
        expect((new DefaultComparator())->compare(1, 1))->toBe(0);
    });

    it('returns a negative integer for compare("a", "b")', function (): void {
        expect((new DefaultComparator())->compare('a', 'b'))->toBeLessThan(0);
    });

    it('returns a positive integer for compare("b", "a")', function (): void {
        expect((new DefaultComparator())->compare('b', 'a'))->toBeGreaterThan(0);
    });

    it('returns zero for compare("a", "a")', function (): void {
        expect((new DefaultComparator())->compare('a', 'a'))->toBe(0);
    });

    it('returns a negative integer for compare(PHP_INT_MIN, PHP_INT_MAX)', function (): void {
        expect((new DefaultComparator())->compare(PHP_INT_MIN, PHP_INT_MAX))->toBeLessThan(0);
    });

    it('satisfies anti-symmetry: compare($a, $b) and compare($b, $a) have opposite signs', function (): void {
        $comparator = new DefaultComparator();

        $forwardInt = $comparator->compare(3, 7);
        $reverseInt = $comparator->compare(7, 3);
        expect($forwardInt < 0)->toBeTrue();
        expect($reverseInt > 0)->toBeTrue();

        $forwardStr = $comparator->compare('apple', 'banana');
        $reverseStr = $comparator->compare('banana', 'apple');
        expect($forwardStr < 0)->toBeTrue();
        expect($reverseStr > 0)->toBeTrue();
    });
});
