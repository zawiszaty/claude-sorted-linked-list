<?php

declare(strict_types=1);

namespace Zawiszaty\ClaudeSortedLinkedList;

enum ListType
{
    case Int;
    case String;

    public function validate(mixed $value): bool
    {
        return match ($this) {
            ListType::Int => is_int($value),
            ListType::String => is_string($value),
        };
    }
}
