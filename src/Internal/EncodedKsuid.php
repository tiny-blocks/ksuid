<?php

declare(strict_types=1);

namespace TinyBlocks\Ksuid\Internal;

use TinyBlocks\Encoder\Base62;
use TinyBlocks\Ksuid\Exceptions\InvalidKsuid;

final readonly class EncodedKsuid
{
    private const int BYTES = 20;
    private const string PATTERN = '/\A[\dA-Za-z]{27}\z/';
    private const string ZERO_BYTE = "\x00";

    private function __construct(private string $value)
    {
        if (preg_match(self::PATTERN, $value) !== 1) {
            throw new InvalidKsuid(ksuid: $value);
        }
    }

    public static function from(string $value): EncodedKsuid
    {
        return new EncodedKsuid(value: $value);
    }

    public function toBytes(): string
    {
        $significant = ltrim(Base62::from(value: $this->value)->decode(), self::ZERO_BYTE);

        if (strlen($significant) > self::BYTES) {
            throw new InvalidKsuid(ksuid: $this->value);
        }

        return str_pad($significant, self::BYTES, self::ZERO_BYTE, STR_PAD_LEFT);
    }
}
