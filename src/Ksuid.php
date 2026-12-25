<?php

declare(strict_types=1);

namespace TinyBlocks\Ksuid;

use JsonSerializable;
use TinyBlocks\Encoder\Base62;
use TinyBlocks\Ksuid\Exceptions\InvalidKsuid;
use TinyBlocks\Ksuid\Exceptions\InvalidKsuidForInspection;
use TinyBlocks\Ksuid\Exceptions\InvalidPayloadSize;
use TinyBlocks\Ksuid\Exceptions\TimestampOutOfRange;
use TinyBlocks\Ksuid\Internal\EncodedKsuid;
use TinyBlocks\Ksuid\Internal\Payload;
use TinyBlocks\Ksuid\Internal\Timestamp;
use TinyBlocks\Mapper\ScalarCodec;

/**
 * Globally unique, partially time-sortable identifier (KSUID).
 *
 * <p>Holds the seconds since the Ksuid epoch (1400000000 in Unix time, 2014-05-13 16:53:20 UTC) in 32 bits,
 * followed by a payload of 16 bytes. The text and the bytes sort by that time, to the second.</p>
 */
#[ScalarCodec(decode: 'fromPayload', encode: 'toString')]
final readonly class Ksuid implements JsonSerializable
{
    public const int ENCODED_SIZE = 27;
    private const string HASH_ALGORITHM = 'xxh128';

    private function __construct(private Payload $payload, private Timestamp $timestamp)
    {
    }

    /**
     * Creates a Ksuid from a raw payload and a timestamp.
     *
     * @param string $payload The raw payload bytes.
     * @param int $timestamp The timestamp in seconds since the Ksuid epoch.
     * @return Ksuid The created instance.
     * @throws InvalidPayloadSize If the payload does not have the exact required size.
     * @throws TimestampOutOfRange If the timestamp does not fit in 32 bits.
     */
    public static function from(string $payload, int $timestamp): Ksuid
    {
        return new Ksuid(payload: Payload::from(value: $payload), timestamp: Timestamp::from(value: $timestamp));
    }

    /**
     * Creates a Ksuid from a random payload and the current time.
     *
     * @return Ksuid The created instance.
     * @throws TimestampOutOfRange If the clock is outside the range of the timestamp, from 2014 to 2150.
     */
    public static function random(): Ksuid
    {
        return new Ksuid(payload: Payload::random(), timestamp: Timestamp::fromCurrentTime());
    }

    /**
     * Creates a Ksuid from a Base62-encoded value.
     *
     * <p>Reads back what <code>{@see Ksuid::value()}</code> writes.</p>
     *
     * @param string $value The Base62-encoded Ksuid value.
     * @return Ksuid The created instance.
     * @throws InvalidKsuid If the value does not have exactly 27 Base62 characters, or exceeds the greatest Ksuid.
     */
    public static function fromPayload(string $value): Ksuid
    {
        $bytes = EncodedKsuid::from(value: $value)->toBytes();

        return new Ksuid(payload: Payload::fromBytes(value: $bytes), timestamp: Timestamp::fromBytes(value: $bytes));
    }

    /**
     * Returns the components encoded in a Base62 Ksuid.
     *
     * @param string $ksuid The Base62-encoded Ksuid value.
     * @return array<string, int|string> The formatted time, payload, and timestamp.
     * @throws InvalidKsuidForInspection If the value is not a valid Ksuid.
     */
    public static function inspectFrom(string $ksuid): array
    {
        try {
            $inspected = Ksuid::fromPayload(value: $ksuid);
        } catch (InvalidKsuid) {
            throw new InvalidKsuidForInspection(ksuid: $ksuid);
        }

        return [
            'time'      => $inspected->timestamp->toUnixTimeFormatted(),
            'payload'   => $inspected->payload(),
            'timestamp' => $inspected->timestamp()
        ];
    }

    /**
     * Creates a Ksuid from a timestamp with a random payload.
     *
     * @param int $value The timestamp in seconds since the Ksuid epoch.
     * @return Ksuid The created instance.
     * @throws TimestampOutOfRange If the timestamp does not fit in 32 bits.
     */
    public static function fromTimestamp(int $value): Ksuid
    {
        return new Ksuid(payload: Payload::random(), timestamp: Timestamp::from(value: $value));
    }

    /**
     * Returns the raw byte representation of the Ksuid.
     *
     * @return string The raw bytes.
     */
    public function bytes(): string
    {
        return sprintf('%s%s', pack('N', $this->timestamp->getValue()), $this->payload->getValue());
    }

    /**
     * Returns the Base62-encoded Ksuid value.
     *
     * @return string The Base62-encoded value.
     */
    public function value(): string
    {
        $encoder = Base62::from(value: $this->bytes());
        $encoded = $encoder->encode();

        return str_pad($encoded, self::ENCODED_SIZE, '0', STR_PAD_LEFT);
    }

    /**
     * Tells whether this Ksuid holds the same timestamp and payload as another Ksuid.
     *
     * @param Ksuid $other The Ksuid to compare against.
     * @return bool True when both are the same identifier.
     */
    public function equals(Ksuid $other): bool
    {
        return $other->bytes() === $this->bytes();
    }

    /**
     * Returns the payload as a hexadecimal string.
     *
     * @return string The hexadecimal payload.
     */
    public function payload(): string
    {
        return bin2hex($this->payload->getValue());
    }

    /**
     * Returns a deterministic hash of this Ksuid.
     *
     * @return string The hash, the same for every equal Ksuid.
     */
    public function hashCode(): string
    {
        return hash(self::HASH_ALGORITHM, $this->bytes());
    }

    /**
     * Returns the Ksuid as a string.
     *
     * @return string The Base62-encoded value.
     */
    public function toString(): string
    {
        return $this->value();
    }

    /**
     * Returns the Unix time in seconds.
     *
     * @return int The Unix time.
     */
    public function unixTime(): int
    {
        return $this->timestamp->getUnixTime();
    }

    /**
     * Returns the Ksuid timestamp.
     *
     * @return int The timestamp in seconds since the Ksuid epoch.
     */
    public function timestamp(): int
    {
        return $this->timestamp->getValue();
    }

    /**
     * Returns the Ksuid as a JSON string.
     *
     * @return string The Base62-encoded value.
     */
    public function jsonSerialize(): string
    {
        return $this->value();
    }
}
