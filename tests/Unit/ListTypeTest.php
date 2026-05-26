<?php

declare(strict_types=1);

use Zawiszaty\ClaudeSortedLinkedList\ListType;

describe('ListType::Int->validate()', function (): void {
    it('returns true for an integer value', function (): void {
        expect(ListType::Int->validate(0))->toBeTrue();
        expect(ListType::Int->validate(42))->toBeTrue();
        expect(ListType::Int->validate(-1))->toBeTrue();
    });

    it('returns false for a string value', function (): void {
        expect(ListType::Int->validate('42'))->toBeFalse();
        expect(ListType::Int->validate(''))->toBeFalse();
    });

    it('returns false for a float value', function (): void {
        expect(ListType::Int->validate(1.0))->toBeFalse();
        expect(ListType::Int->validate(3.14))->toBeFalse();
    });

    it('returns false for a boolean value', function (): void {
        expect(ListType::Int->validate(true))->toBeFalse();
        expect(ListType::Int->validate(false))->toBeFalse();
    });

    it('returns false for null', function (): void {
        expect(ListType::Int->validate(null))->toBeFalse();
    });

    it('returns false for an array', function (): void {
        expect(ListType::Int->validate([]))->toBeFalse();
        expect(ListType::Int->validate([1, 2, 3]))->toBeFalse();
    });

    it('does not coerce numeric string "1" to int', function (): void {
        expect(ListType::Int->validate('1'))->toBeFalse();
    });
});

describe('ListType::String->validate()', function (): void {
    it('returns true for a string value', function (): void {
        expect(ListType::String->validate(''))->toBeTrue();
        expect(ListType::String->validate('hello'))->toBeTrue();
        expect(ListType::String->validate('42'))->toBeTrue();
    });

    it('returns false for an integer value', function (): void {
        expect(ListType::String->validate(42))->toBeFalse();
        expect(ListType::String->validate(0))->toBeFalse();
    });

    it('returns false for a float value', function (): void {
        expect(ListType::String->validate(1.0))->toBeFalse();
        expect(ListType::String->validate(3.14))->toBeFalse();
    });

    it('returns false for a boolean value', function (): void {
        expect(ListType::String->validate(true))->toBeFalse();
        expect(ListType::String->validate(false))->toBeFalse();
    });

    it('returns false for null', function (): void {
        expect(ListType::String->validate(null))->toBeFalse();
    });

    it('returns false for an array', function (): void {
        expect(ListType::String->validate([]))->toBeFalse();
        expect(ListType::String->validate(['a', 'b']))->toBeFalse();
    });

    it('does not coerce integer 1 to string', function (): void {
        expect(ListType::String->validate(1))->toBeFalse();
    });
});
