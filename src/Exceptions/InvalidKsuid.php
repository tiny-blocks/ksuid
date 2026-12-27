<?php

declare(strict_types=1);

namespace TinyBlocks\Ksuid\Exceptions;

use RuntimeException;

/**
 * Raised when a value is neither the text nor the bytes of a Ksuid.
 */
final class InvalidKsuid extends RuntimeException
{
    public function __construct(string $ksuid)
    {
        $template = 'The value <%s> is not a valid KSUID.';

        parent::__construct(message: sprintf($template, addcslashes($ksuid, "\0..\37\177..\377")));
    }
}
