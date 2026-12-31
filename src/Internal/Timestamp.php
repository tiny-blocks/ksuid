<?php

declare(strict_types=1);

namespace TinyBlocks\Ksuid\Internal;

use TinyBlocks\Ksuid\Exceptions\TimestampOutOfRange;
use TinyBlocks\Time\Instant;
use TinyBlocks\Time\Timezone;

final readonly class Timestamp
{
    public const int EPOCH = 1_400_000_000;
    private const int MAXIMUM = 4_294_967_295;
    private const int MINIMUM = 0;

    private function __construct(private int $value)
    {
        if ($value < self::MINIMUM || $value > self::MAXIMUM) {
            throw new TimestampOutOfRange(maximum: self::MAXIMUM, minimum: self::MINIMUM, timestamp: $value);
        }
    }

    public static function from(int $value): Timestamp
    {
        return new Timestamp(value: $value);
    }

    public static function fromBytes(string $value): Timestamp
    {
        $unpacked = unpack('Nuint', $value);

        return new Timestamp(value: $unpacked['uint']);
    }

    public static function fromCurrentTime(): Timestamp
    {
        return Timestamp::fromUnixSeconds(value: Instant::now()->toUnixSeconds());
    }

    public static function fromUnixSeconds(int $value): Timestamp
    {
        $maximum = (self::EPOCH + self::MAXIMUM);

        if ($value < self::EPOCH || $value > $maximum) {
            throw new TimestampOutOfRange(maximum: $maximum, minimum: self::EPOCH, timestamp: $value);
        }

        return new Timestamp(value: ($value - self::EPOCH));
    }

    public function value(): int
    {
        return $this->value;
    }

    public function equals(Timestamp $other): bool
    {
        return $this->value === $other->value;
    }

    public function toUnixSeconds(): int
    {
        return ($this->value + self::EPOCH);
    }

    public function toUnixTimeFormatted(): string
    {
        return Instant::fromUnixSeconds(seconds: $this->toUnixSeconds())
            ->toDateTimeImmutable()
            ->setTimezone(Timezone::local()->toDateTimeZone())
            ->format('Y-m-d H:i:s O T');
    }
}
