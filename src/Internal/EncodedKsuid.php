<?php

declare(strict_types=1);

namespace TinyBlocks\Ksuid\Internal;

use TinyBlocks\Encoder\Base62;
use TinyBlocks\Ksuid\Ksuid;

final readonly class EncodedKsuid
{
    private const string PATTERN = '/\A[\dA-Za-z]{27}\z/';
    private const string GREATEST = 'aWgEPTl1tmebfsQzFP4bxwgy80V';
    private const string ZERO_BYTE = "\x00";

    private function __construct(private string $value)
    {
    }

    public static function tryFrom(string $value): ?EncodedKsuid
    {
        $isEncoded = (preg_match(self::PATTERN, $value) === 1 && strcmp($value, self::GREATEST) <= 0);

        return $isEncoded ? new EncodedKsuid(value: $value) : null;
    }

    public function toBytes(): string
    {
        $significant = ltrim(Base62::from(value: $this->value)->decode(), self::ZERO_BYTE);

        return str_pad($significant, Ksuid::RAW_SIZE, self::ZERO_BYTE, STR_PAD_LEFT);
    }
}
