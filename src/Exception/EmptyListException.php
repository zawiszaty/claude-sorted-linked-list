<?php

declare(strict_types=1);

namespace Zawiszaty\ClaudeSortedLinkedList\Exception;

use UnderflowException;

final class EmptyListException extends UnderflowException
{
    public function __construct(string $message = 'Cannot access elements of an empty list.')
    {
        parent::__construct($message);
    }
}
