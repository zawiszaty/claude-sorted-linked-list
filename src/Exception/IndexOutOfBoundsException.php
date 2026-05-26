<?php

declare(strict_types=1);

namespace Zawiszaty\ClaudeSortedLinkedList\Exception;

use OutOfRangeException;

final class IndexOutOfBoundsException extends OutOfRangeException
{
    public function __construct(string $message = 'Index is out of bounds.')
    {
        parent::__construct($message);
    }
}
