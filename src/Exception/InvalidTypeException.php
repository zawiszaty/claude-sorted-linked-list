<?php

declare(strict_types=1);

namespace Zawiszaty\ClaudeSortedLinkedList\Exception;

use InvalidArgumentException;

final class InvalidTypeException extends InvalidArgumentException
{
    public function __construct(string $message = 'Value type does not match the list type.')
    {
        parent::__construct($message);
    }
}
