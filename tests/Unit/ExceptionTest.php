<?php

declare(strict_types=1);

use Zawiszaty\ClaudeSortedLinkedList\Exception\EmptyListException;
use Zawiszaty\ClaudeSortedLinkedList\Exception\IndexOutOfBoundsException;
use Zawiszaty\ClaudeSortedLinkedList\Exception\InvalidTypeException;

describe('InvalidTypeException', function (): void {
    it('can be instantiated with a custom message', function (): void {
        $exception = new InvalidTypeException('Expected int, got string.');

        expect($exception->getMessage())->toBe('Expected int, got string.');
    });

    it('uses a descriptive default message when none is provided', function (): void {
        $exception = new InvalidTypeException();

        expect($exception->getMessage())->not->toBeEmpty();
    });

    it('has the exact default message', function (): void {
        $exception = new InvalidTypeException();

        expect($exception->getMessage())->toBe('Value type does not match the list type.');
    });

    it('extends \\InvalidArgumentException', function (): void {
        $exception = new InvalidTypeException();

        expect($exception)->toBeInstanceOf(\InvalidArgumentException::class);
    });

    it('is caught by \\InvalidArgumentException handler', function (): void {
        $caught = false;

        try {
            throw new InvalidTypeException('type mismatch');
        } catch (\InvalidArgumentException) {
            $caught = true;
        }

        expect($caught)->toBeTrue();
    });

    it('is throwable', function (): void {
        expect(fn() => throw new InvalidTypeException())->toThrow(InvalidTypeException::class);
    });
});

describe('IndexOutOfBoundsException', function (): void {
    it('can be instantiated with a custom message', function (): void {
        $exception = new IndexOutOfBoundsException('Index 5 is out of bounds for list of size 3.');

        expect($exception->getMessage())->toBe('Index 5 is out of bounds for list of size 3.');
    });

    it('uses a descriptive default message when none is provided', function (): void {
        $exception = new IndexOutOfBoundsException();

        expect($exception->getMessage())->not->toBeEmpty();
    });

    it('has the exact default message', function (): void {
        $exception = new IndexOutOfBoundsException();

        expect($exception->getMessage())->toBe('Index is out of bounds.');
    });

    it('extends \\OutOfRangeException', function (): void {
        $exception = new IndexOutOfBoundsException();

        expect($exception)->toBeInstanceOf(\OutOfRangeException::class);
    });

    it('is caught by \\OutOfRangeException handler', function (): void {
        $caught = false;

        try {
            throw new IndexOutOfBoundsException('out of bounds');
        } catch (\OutOfRangeException) {
            $caught = true;
        }

        expect($caught)->toBeTrue();
    });

    it('is throwable', function (): void {
        expect(fn() => throw new IndexOutOfBoundsException())->toThrow(IndexOutOfBoundsException::class);
    });
});

describe('EmptyListException', function (): void {
    it('can be instantiated with a custom message', function (): void {
        $exception = new EmptyListException('Cannot call first() on an empty list.');

        expect($exception->getMessage())->toBe('Cannot call first() on an empty list.');
    });

    it('uses a descriptive default message when none is provided', function (): void {
        $exception = new EmptyListException();

        expect($exception->getMessage())->not->toBeEmpty();
    });

    it('has the exact default message', function (): void {
        $exception = new EmptyListException();

        expect($exception->getMessage())->toBe('Cannot access elements of an empty list.');
    });

    it('extends \\UnderflowException', function (): void {
        $exception = new EmptyListException();

        expect($exception)->toBeInstanceOf(\UnderflowException::class);
    });

    it('is caught by \\UnderflowException handler', function (): void {
        $caught = false;

        try {
            throw new EmptyListException('empty');
        } catch (\UnderflowException) {
            $caught = true;
        }

        expect($caught)->toBeTrue();
    });

    it('is throwable', function (): void {
        expect(fn() => throw new EmptyListException())->toThrow(EmptyListException::class);
    });
});
