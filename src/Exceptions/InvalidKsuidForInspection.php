<?php

declare(strict_types=1);

namespace TinyBlocks\Ksuid\Exceptions;

use RuntimeException;

/**
 * Raised when a value cannot be inspected as a Ksuid.
 */
final class InvalidKsuidForInspection extends RuntimeException
{
    public function __construct(string $ksuid)
    {
        $template = 'The KSUID <%s> is not valid for inspection.';

        parent::__construct(message: sprintf($template, addcslashes($ksuid, "\0..\37\177..\377")));
    }
}
