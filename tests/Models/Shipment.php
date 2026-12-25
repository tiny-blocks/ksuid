<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Ksuid\Models;

use TinyBlocks\Ksuid\Ksuid;

final readonly class Shipment
{
    public function __construct(public Ksuid $id, public string $carrier)
    {
    }
}
