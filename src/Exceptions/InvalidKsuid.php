<?php

declare(strict_types=1);

namespace TinyBlocks\Ksuid\Exceptions;

use RuntimeException;

/**
 * Raised when a value is not the text of a Ksuid.
 */
final class InvalidKsuid extends RuntimeException
{
    public function __construct(string $ksuid)
    {
        $template = 'The value <%s> is not a valid KSUID.';

        parent::__construct(message: sprintf($template, $ksuid));
    }
}
