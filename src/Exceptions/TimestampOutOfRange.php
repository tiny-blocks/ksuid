<?php

declare(strict_types=1);

namespace TinyBlocks\Ksuid\Exceptions;

use RuntimeException;

/**
 * Raised when a timestamp does not fit in the 32 bits a Ksuid reserves for it.
 */
final class TimestampOutOfRange extends RuntimeException
{
    public function __construct(int $maximum, int $minimum, int $timestamp)
    {
        $template = 'Timestamp <%s> is out of range. It must be between <%s> and <%s>.';

        parent::__construct(message: sprintf($template, $timestamp, $minimum, $maximum));
    }
}
