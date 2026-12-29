<?php

declare(strict_types=1);

namespace TinyBlocks\Ksuid\Internal;

trait JsonBehavior
{
    public function jsonSerialize(): string
    {
        return $this->toString();
    }
}
