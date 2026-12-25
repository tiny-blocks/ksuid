<?php

declare(strict_types=1);

namespace TinyBlocks\Ksuid\Internal;

use DateTime;
use DateTimeZone;
use TinyBlocks\Ksuid\Exceptions\TimestampOutOfRange;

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
        return new Timestamp(value: (time() - self::EPOCH));
    }

    public function getValue(): int
    {
        return $this->value;
    }

    public function getUnixTime(): int
    {
        return ($this->value + self::EPOCH);
    }

    public function toUnixTimeFormatted(): string
    {
        $timezone = new DateTimeZone(timezone: date_default_timezone_get());

        return new DateTime()
            ->setTimezone(timezone: $timezone)
            ->setTimestamp(timestamp: $this->getUnixTime())
            ->format(format: 'Y-m-d H:i:s O T');
    }
}
