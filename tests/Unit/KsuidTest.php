<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Ksuid\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Test\TinyBlocks\Ksuid\Models\Shipment;
use TinyBlocks\Ksuid\Exceptions\InvalidKsuid;
use TinyBlocks\Ksuid\Exceptions\InvalidKsuidForInspection;
use TinyBlocks\Ksuid\Exceptions\InvalidPayloadSize;
use TinyBlocks\Ksuid\Exceptions\TimestampOutOfRange;
use TinyBlocks\Ksuid\Ksuid;
use TinyBlocks\Mapper\Mapper;

final class KsuidTest extends TestCase
{
    private string $defaultTimezone;

    protected function setUp(): void
    {
        $this->defaultTimezone = date_default_timezone_get();
    }

    protected function tearDown(): void
    {
        date_default_timezone_set($this->defaultTimezone);
    }

    public function testEqualsWhenSameValueThenIsEqual(): void
    {
        /** @Given a Ksuid */
        $ksuid = Ksuid::random();

        /** @And another instance read from its value */
        $other = Ksuid::fromPayload(value: $ksuid->value());

        /** @When both are compared */
        $isEqual = $ksuid->equals(other: $other);

        /** @Then they are equal and share the hash code */
        self::assertTrue($isEqual);
        self::assertSame($ksuid->hashCode(), $other->hashCode());
    }

    public function testRandomThenUnixTimeIsTheCurrentTime(): void
    {
        /** @Given the Unix time before the generation */
        $before = time();

        /** @When a random Ksuid is generated */
        $ksuid = Ksuid::random();

        /** @Then its date lies between the start of the scenario and now */
        self::assertGreaterThanOrEqual($before, $ksuid->toUnixSeconds());
        self::assertLessThanOrEqual(time(), $ksuid->toUnixSeconds());
    }

    public function testToStringThenReturnsTheEncodedValue(): void
    {
        /** @Given a Ksuid read from its value */
        $ksuid = Ksuid::fromPayload(value: '0ujtsYcgvSTl8PAuAdqWYSMnLOv');

        /** @When it is converted to a string */
        $actual = $ksuid->toString();

        /** @Then the string is the encoded value */
        self::assertSame('0ujtsYcgvSTl8PAuAdqWYSMnLOv', $actual);
    }

    public function testJsonEncodeThenWritesTheEncodedValue(): void
    {
        /** @Given a Ksuid read from its value */
        $ksuid = Ksuid::fromPayload(value: '0ujtsYcgvSTl8PAuAdqWYSMnLOv');

        /** @When it is encoded as JSON inside an array */
        $actual = json_encode(['id' => $ksuid]);

        /** @Then the JSON carries the encoded value */
        self::assertSame('{"id":"0ujtsYcgvSTl8PAuAdqWYSMnLOv"}', $actual);

        /** @And toJson gives the text of json_encode */
        self::assertSame(json_encode($ksuid), $ksuid->toJson());
    }

    public function testRandomThenGeneratesValueOfEncodedSize(): void
    {
        /** @When a random Ksuid is generated */
        $ksuid = Ksuid::random();

        /** @Then it exposes raw bytes and a Base62 value of the encoded size */
        self::assertSame(20, strlen($ksuid->toBytes()));
        self::assertSame(Ksuid::ENCODED_SIZE, strlen($ksuid->value()));
    }

    public function testCastToStringThenReturnsTheEncodedValue(): void
    {
        /** @Given a Ksuid read from its value */
        $ksuid = Ksuid::fromString(value: '0ujtsYcgvSTl8PAuAdqWYSMnLOv');

        /** @When it is written inside a text */
        $actual = sprintf('/orders/%s', $ksuid);

        /** @Then the text has the encoded value */
        self::assertSame('/orders/0ujtsYcgvSTl8PAuAdqWYSMnLOv', $actual);
    }

    #[DataProvider('providerForDifferentKsuids')]
    public function testEqualsWhenComponentDiffersThenIsNotEqual(Ksuid $ksuid, Ksuid $other): void
    {
        /** @Given two Ksuids that differ in one component */

        /** @When both are compared */
        $isEqual = $ksuid->equals(other: $other);

        /** @Then they are different and so are their hash codes */
        self::assertFalse($isEqual);
        self::assertNotSame($ksuid->hashCode(), $other->hashCode());
    }

    #[DataProvider('providerForUnixTimes')]
    public function testFromUnixSecondsWhenInRangeThenKeepsTheTime(int $unixTime, int $timestamp): void
    {
        /** @Given a Unix time that a Ksuid can hold, with its distance from the Ksuid epoch */

        /** @When a Ksuid is created from the Unix time */
        $ksuid = Ksuid::fromUnixSeconds(value: $unixTime);

        /** @Then it holds that time */
        self::assertSame($unixTime, $ksuid->toUnixSeconds());
        self::assertSame($timestamp, $ksuid->timestamp());
    }

    public function testFromWhenTimestampGivenThenComputesUnixTime(): void
    {
        /** @Given a timestamp in seconds since the Ksuid epoch */
        $timestamp = 107611700;

        /** @When a Ksuid is created from the timestamp */
        $ksuid = Ksuid::fromTimestamp(value: $timestamp);

        /** @Then it keeps the timestamp and derives the Unix time */
        self::assertSame($timestamp, $ksuid->timestamp());
        self::assertSame(1507611700, $ksuid->toUnixSeconds());
    }

    #[DataProvider('providerForReferenceKsuids')]
    public function testFromBytesWhenReferenceBytesThenReadsTheKsuid(
        string $value,
        string $payload,
        int $timestamp
    ): void {
        /** @Given the bytes of a value published by the reference implementation */
        $bytes = pack('NH32', $timestamp, $payload);

        /** @When a Ksuid is created from the bytes */
        $ksuid = Ksuid::fromBytes(value: $bytes);

        /** @Then it is written as the published value and as the same bytes */
        self::assertSame($value, $ksuid->value());
        self::assertSame($bytes, $ksuid->toBytes());
    }

    public function testValueWhenEncodedShorterThanSizeThenLeftPadded(): void
    {
        /** @Given a Ksuid whose payload and timestamp encode below the fixed size */
        $ksuid = Ksuid::from(payload: str_repeat("\x00", 16), timestamp: 0);

        /** @When the Base62 value is retrieved */
        $value = $ksuid->value();

        /** @Then the value is left-padded to the encoded size */
        self::assertSame(Ksuid::ENCODED_SIZE, strlen($value));
    }

    #[DataProvider('providerForInvalidByteSizes')]
    public function testFromBytesWhenSizeInvalidThenThrowsInvalidKsuid(string $value, string $described): void
    {
        /** @Given raw bytes whose size is not the one of a Ksuid */

        /** @Then an InvalidKsuid is raised describing the bytes with printable characters only */
        $template = 'The value <%s> is not a valid KSUID.';
        $this->expectException(InvalidKsuid::class);
        $this->expectExceptionMessage(sprintf($template, $described));

        /** @When a Ksuid is created from the bytes */
        Ksuid::fromBytes(value: $value);
    }

    #[DataProvider('providerForValidKsuids')]
    public function testInspectFromWhenValidKsuidThenReturnsComponents(
        string $ksuid,
        string $timezone,
        array $expected
    ): void {
        /** @Given a valid Base62 Ksuid and a target timezone */

        /** @And the timezone is applied to the runtime */
        date_default_timezone_set($timezone);

        /** @When the Ksuid is inspected */
        $components = Ksuid::inspectFrom(ksuid: $ksuid);

        /** @Then the formatted time, payload, and timestamp match the expected components */
        self::assertSame($expected, $components);
    }

    #[DataProvider('providerForMalformedKsuids')]
    public function testTryFromStringWhenValueMalformedThenReturnsNull(string $value): void
    {
        /** @Given a value that no Ksuid is written as */

        /** @When a Ksuid is created from the value, if it is one */
        $ksuid = Ksuid::tryFromString(value: $value);

        /** @Then there is no Ksuid */
        self::assertNull($ksuid);
    }

    public function testSerializeThenWritesTheTimestampBeforeThePayload(): void
    {
        /** @Given a Ksuid */
        $ksuid = Ksuid::from(payload: 'ABCDEFGHIJKLMNOP', timestamp: 107608047);

        /** @When it is serialized */
        $serialized = serialize($ksuid);

        /** @Then the text holds the timestamp and the payload, each one under its own name */
        self::assertSame(implode('', [
            'O:22:"TinyBlocks\Ksuid\Ksuid":2:{',
            "s:33:\"\0TinyBlocks\Ksuid\Ksuid\0timestamp\";O:35:\"TinyBlocks\Ksuid\Internal\Timestamp\":1:{",
            "s:42:\"\0TinyBlocks\Ksuid\Internal\Timestamp\0value\";i:107608047;}",
            "s:31:\"\0TinyBlocks\Ksuid\Ksuid\0payload\";O:33:\"TinyBlocks\Ksuid\Internal\Payload\":1:{",
            "s:40:\"\0TinyBlocks\Ksuid\Internal\Payload\0value\";s:16:\"ABCDEFGHIJKLMNOP\";}}"
        ]), $serialized);
    }

    #[DataProvider('providerForReferenceKsuids')]
    public function testTryFromStringWhenReferenceValueThenReadsTheKsuid(
        string $value,
        string $payload,
        int $timestamp
    ): void {
        /** @Given components published by the reference implementation, with their value */
        $expected = Ksuid::from(payload: (string)hex2bin($payload), timestamp: $timestamp);

        /** @When a Ksuid is created from the value, if it is one */
        $ksuid = Ksuid::tryFromString(value: $value);

        /** @Then it is the Ksuid of those components */
        self::assertTrue($ksuid?->equals(other: $expected));
    }

    #[DataProvider('providerForReferenceKsuids')]
    public function testFromStringWhenReferenceValueThenReadsTheComponents(
        string $value,
        string $payload,
        int $timestamp
    ): void {
        /** @Given a value published by the reference implementation, with its components */

        /** @When a Ksuid is created from the value */
        $ksuid = Ksuid::fromString(value: $value);

        /** @Then it holds the same components and is written as the same value */
        self::assertSame($value, $ksuid->value());
        self::assertSame($payload, $ksuid->payload());
        self::assertSame($timestamp, $ksuid->timestamp());
    }

    #[DataProvider('providerForMalformedKsuids')]
    public function testFromStringWhenValueMalformedThenThrowsInvalidKsuid(string $value): void
    {
        /** @Given a value that no Ksuid is written as */

        /** @Then an InvalidKsuid is raised describing the value */
        $template = 'The value <%s> is not a valid KSUID.';
        $this->expectException(InvalidKsuid::class);
        $this->expectExceptionMessage(sprintf($template, $value));

        /** @When a Ksuid is created from the value */
        Ksuid::fromString(value: $value);
    }

    public function testToJsonWhenPropertyIsKsuidThenWritesTheEncodedValue(): void
    {
        /** @Given a shipment identified by a Ksuid */
        $shipment = new Shipment(id: Ksuid::fromPayload(value: '0ujtsYcgvSTl8PAuAdqWYSMnLOv'), carrier: 'Blue Line');

        /** @When the mapper writes the shipment */
        $actual = Mapper::create()->toJson(source: $shipment);

        /** @Then the identifier is a string, never the raw bytes */
        self::assertSame('{"id":"0ujtsYcgvSTl8PAuAdqWYSMnLOv","carrier":"Blue Line"}', $actual);
    }

    #[DataProvider('providerForReferenceKsuids')]
    public function testFromPayloadWhenReferenceValueThenReadsTheComponents(
        string $value,
        string $payload,
        int $timestamp
    ): void {
        /** @Given a value published by the reference implementation, with its components */

        /** @When a Ksuid is created from the value */
        $ksuid = Ksuid::fromPayload(value: $value);

        /** @Then it holds the same components and is written as the same value */
        self::assertSame($value, $ksuid->value());
        self::assertSame($payload, $ksuid->payload());
        self::assertSame($timestamp, $ksuid->timestamp());
        self::assertSame(20, strlen($ksuid->toBytes()));
    }

    #[DataProvider('providerForMalformedKsuids')]
    public function testFromPayloadWhenValueMalformedThenThrowsInvalidKsuid(string $value): void
    {
        /** @Given a value that no Ksuid is written as */

        /** @Then an InvalidKsuid is raised describing the value */
        $template = 'The value <%s> is not a valid KSUID.';
        $this->expectException(InvalidKsuid::class);
        $this->expectExceptionMessage(sprintf($template, $value));

        /** @When a Ksuid is created from the value */
        Ksuid::fromPayload(value: $value);
    }

    public function testSortWhenPayloadsInOppositeOrderThenOldestComesFirst(): void
    {
        /** @Given a Ksuid of the first second, with the greatest payload */
        $oldest = Ksuid::from(payload: str_repeat("\xff", 16), timestamp: 1);

        /** @And a Ksuid of the next second, with the smallest payload */
        $newest = Ksuid::from(payload: str_repeat("\x00", 16), timestamp: 2);

        /** @And a list that starts with the newest */
        $ksuids = [$newest, $oldest];

        /** @When the list is sorted */
        sort($ksuids);

        /** @Then the oldest comes first */
        self::assertSame([$oldest, $newest], $ksuids);
    }

    public function testUnserializeWhenPayloadWrittenFirstThenReadsTheKsuid(): void
    {
        /** @Given the serialized text of a Ksuid, with its payload before its timestamp */
        $serialized = implode('', [
            'O:22:"TinyBlocks\Ksuid\Ksuid":2:{',
            "s:31:\"\0TinyBlocks\Ksuid\Ksuid\0payload\";O:33:\"TinyBlocks\Ksuid\Internal\Payload\":1:{",
            "s:40:\"\0TinyBlocks\Ksuid\Internal\Payload\0value\";s:16:\"ABCDEFGHIJKLMNOP\";}",
            "s:33:\"\0TinyBlocks\Ksuid\Ksuid\0timestamp\";O:35:\"TinyBlocks\Ksuid\Internal\Timestamp\":1:{",
            "s:42:\"\0TinyBlocks\Ksuid\Internal\Timestamp\0value\";i:107608047;}}"
        ]);

        /** @When it is read */
        $ksuid = unserialize($serialized);

        /** @Then it is the Ksuid that was written */
        self::assertInstanceOf(Ksuid::class, $ksuid);
        self::assertSame('0ujtsV569dcR0cVF5W6eucK153A', $ksuid->value());
    }

    #[DataProvider('providerForUnprintableKsuids')]
    public function testFromStringWhenValueUnprintableThenDescribesItEscaped(string $value, string $described): void
    {
        /** @Given a value with characters that are not printable */

        /** @Then an InvalidKsuid is raised describing the value with printable characters only */
        $template = 'The value <%s> is not a valid KSUID.';
        $this->expectException(InvalidKsuid::class);
        $this->expectExceptionMessage(sprintf($template, $described));

        /** @When a Ksuid is created from the value */
        Ksuid::fromString(value: $value);
    }

    public function testFromWhenPayloadAndTimestampThenEncodesToExpectedValue(): void
    {
        /** @Given a raw payload */
        $payload = (string)hex2bin('9850EEEC191BF4FF26F99315CE43B0C8');

        /** @And a timestamp in seconds since the Ksuid epoch */
        $timestamp = 107611700;

        /** @When a Ksuid is created from the payload and timestamp */
        $ksuid = Ksuid::from(payload: $payload, timestamp: $timestamp);

        /** @Then it encodes to the expected Base62 value and components */
        self::assertSame($timestamp, $ksuid->timestamp());
        self::assertSame(bin2hex($payload), $ksuid->payload());
        self::assertSame('0uk1Hbc9dQ9pxyTqJ93IUrfhdGq', $ksuid->value());
        self::assertSame(20, strlen($ksuid->toBytes()));
    }

    #[DataProvider('providerForUnprintableKsuids')]
    public function testInspectFromWhenValueUnprintableThenDescribesItEscaped(string $value, string $described): void
    {
        /** @Given a value with characters that are not printable */

        /** @Then an InvalidKsuidForInspection is raised describing the value with printable characters only */
        $template = 'The KSUID <%s> is not valid for inspection.';
        $this->expectException(InvalidKsuidForInspection::class);
        $this->expectExceptionMessage(sprintf($template, $described));

        /** @When the value is inspected */
        Ksuid::inspectFrom(ksuid: $value);
    }

    #[DataProvider('providerForInvalidPayloadSizes')]
    public function testFromWhenPayloadSizeInvalidThenThrowsInvalidPayloadSize(string $payload, int $currentSize): void
    {
        /** @Given a payload whose size differs from the required payload size */

        /** @Then an InvalidPayloadSize is raised describing the size mismatch */
        $template = 'Current length is <%s> bytes. Payload size must be exactly <%s> bytes.';
        $this->expectException(InvalidPayloadSize::class);
        $this->expectExceptionMessage(sprintf($template, $currentSize, 16));

        /** @When a Ksuid is created from the undersized payload */
        Ksuid::from(payload: $payload, timestamp: 0);
    }

    #[DataProvider('providerForReferenceKsuids')]
    public function testFromWhenReferenceComponentsThenWritesTheReferenceValue(
        string $value,
        string $payload,
        int $timestamp
    ): void {
        /** @Given components published by the reference implementation, with their value */

        /** @When a Ksuid is created from the components */
        $ksuid = Ksuid::from(payload: (string)hex2bin($payload), timestamp: $timestamp);

        /** @Then it is written as the published value */
        self::assertSame($value, $ksuid->value());
    }

    public function testToObjectWhenPropertyIsEncodedValueThenReadsTheKsuidBack(): void
    {
        /** @Given a shipment written with the encoded value of its identifier */
        $source = ['id' => '0ujtsYcgvSTl8PAuAdqWYSMnLOv', 'carrier' => 'Blue Line'];

        /** @When the mapper reads the shipment */
        $shipment = Mapper::create()->toObject(type: Shipment::class, source: $source);

        /** @Then the identifier is the Ksuid of that value */
        self::assertSame('0ujtsYcgvSTl8PAuAdqWYSMnLOv', $shipment->id->value());
    }

    #[DataProvider('providerForTimestampsOutOfRange')]
    public function testFromTimestampWhenOutOfRangeThenThrowsTimestampOutOfRange(int $timestamp): void
    {
        /** @Given a timestamp that does not fit in 32 bits */

        /** @Then a TimestampOutOfRange is raised */
        $this->expectException(TimestampOutOfRange::class);

        /** @When a Ksuid is created from the timestamp */
        Ksuid::fromTimestamp(value: $timestamp);
    }

    #[DataProvider('providerForTimestampsOutOfRange')]
    public function testFromWhenTimestampOutOfRangeThenThrowsTimestampOutOfRange(int $timestamp): void
    {
        /** @Given a timestamp that does not fit in 32 bits */

        /** @Then a TimestampOutOfRange is raised describing the timestamp and the range */
        $template = 'Timestamp <%s> is out of range. It must be between <0> and <4294967295>.';
        $this->expectException(TimestampOutOfRange::class);
        $this->expectExceptionMessage(sprintf($template, $timestamp));

        /** @When a Ksuid is created from the timestamp */
        Ksuid::from(payload: str_repeat("\x00", 16), timestamp: $timestamp);
    }

    #[DataProvider('providerForUnixTimesOutOfRange')]
    public function testFromUnixSecondsWhenOutOfRangeThenThrowsTimestampOutOfRange(int $unixTime): void
    {
        /** @Given a Unix time that no Ksuid can hold */

        /** @Then a TimestampOutOfRange is raised describing the Unix time and its range */
        $template = 'Timestamp <%s> is out of range. It must be between <1400000000> and <5694967295>.';
        $this->expectException(TimestampOutOfRange::class);
        $this->expectExceptionMessage(sprintf($template, $unixTime));

        /** @When a Ksuid is created from the Unix time */
        Ksuid::fromUnixSeconds(value: $unixTime);
    }

    public function testInspectFromWhenLengthInvalidThenThrowsInvalidKsuidForInspection(): void
    {
        /** @Given a value whose length is not the Ksuid encoded size */
        $ksuid = '0ujts';

        /** @Then an InvalidKsuidForInspection is raised describing the invalid value */
        $template = 'The KSUID <%s> is not valid for inspection.';
        $this->expectException(InvalidKsuidForInspection::class);
        $this->expectExceptionMessage(sprintf($template, $ksuid));

        /** @When the value is inspected */
        Ksuid::inspectFrom(ksuid: $ksuid);
    }

    #[DataProvider('providerForMalformedKsuids')]
    public function testInspectFromWhenValueMalformedThenThrowsInvalidKsuidForInspection(string $value): void
    {
        /** @Given a value that no Ksuid is written as */

        /** @Then an InvalidKsuidForInspection is raised describing the value */
        $template = 'The KSUID <%s> is not valid for inspection.';
        $this->expectException(InvalidKsuidForInspection::class);
        $this->expectExceptionMessage(sprintf($template, $value));

        /** @When the value is inspected */
        Ksuid::inspectFrom(ksuid: $value);
    }

    public static function providerForUnixTimes(): array
    {
        return [
            'First second of the epoch' => ['unixTime' => 1400000000, 'timestamp' => 0],
            'A day of 2023'             => ['unixTime' => 1686353450, 'timestamp' => 286353450],
            'Last second that fits'     => ['unixTime' => 5694967295, 'timestamp' => 4294967295]
        ];
    }

    public static function providerForValidKsuids(): array
    {
        return [
            'Ksuid 2QzPUGEaAKHhVcQYrqQodbiZat1 in America/Sao_Paulo' => [
                'ksuid'    => '2QzPUGEaAKHhVcQYrqQodbiZat1',
                'timezone' => 'America/Sao_Paulo',
                'expected' => [
                    'time'      => '2023-06-09 20:30:50 -0300 -03',
                    'payload'   => '464932c1194da98e752145d72b8f0aab',
                    'timestamp' => 286353450
                ]
            ],
            'Ksuid 0ujzPyRiIAffKhBux4PvQdDqMHY in America/Sao_Paulo' => [
                'ksuid'    => '0ujzPyRiIAffKhBux4PvQdDqMHY',
                'timezone' => 'America/Sao_Paulo',
                'expected' => [
                    'time'      => '2017-10-10 01:46:20 -0300 -03',
                    'payload'   => '73fc1aa3b2446246d6e89fcd909e8fe8',
                    'timestamp' => 107610780
                ]
            ],
            'Ksuid 0ujzPyRiIAffKhBux4PvQdDqMHY in America/New_York' => [
                'ksuid'    => '0ujzPyRiIAffKhBux4PvQdDqMHY',
                'timezone' => 'America/New_York',
                'expected' => [
                    'time'      => '2017-10-10 00:46:20 -0400 EDT',
                    'payload'   => '73fc1aa3b2446246d6e89fcd909e8fe8',
                    'timestamp' => 107610780
                ]
            ],
            'Ksuid 0ujzPyRiIAffKhBux4PvQdDqMHY in Europe/London' => [
                'ksuid'    => '0ujzPyRiIAffKhBux4PvQdDqMHY',
                'timezone' => 'Europe/London',
                'expected' => [
                    'time'      => '2017-10-10 05:46:20 +0100 BST',
                    'payload'   => '73fc1aa3b2446246d6e89fcd909e8fe8',
                    'timestamp' => 107610780
                ]
            ]
        ];
    }

    public static function providerForDifferentKsuids(): array
    {
        $payload = str_repeat("\x01", 16);

        return [
            'Different payload'   => [
                'ksuid' => Ksuid::from(payload: $payload, timestamp: 107608047),
                'other' => Ksuid::from(payload: str_repeat("\x02", 16), timestamp: 107608047)
            ],
            'Different timestamp' => [
                'ksuid' => Ksuid::from(payload: $payload, timestamp: 107608047),
                'other' => Ksuid::from(payload: $payload, timestamp: 107608048)
            ]
        ];
    }

    public static function providerForMalformedKsuids(): array
    {
        return [
            'Empty value'                     => ['value' => ''],
            'One character short'             => ['value' => '0ujtsYcgvSTl8PAuAdqWYSMnLO'],
            'One character long'              => ['value' => '0ujtsYcgvSTl8PAuAdqWYSMnLOv0'],
            'Greatest value plus one'         => ['value' => 'aWgEPTl1tmebfsQzFP4bxwgy80W'],
            'All characters at the maximum'   => ['value' => 'zzzzzzzzzzzzzzzzzzzzzzzzzzz'],
            'Character outside the alphabet'  => ['value' => 'aWgEPTl1tmebfsQzFP4bxwgy80!'],
            'First and last printable bytes'  => ['value' => ' ~'],
            'Prefix before a valid value'     => ['value' => 'ABC0ujtsYcgvSTl8PAuAdqWYSMnLOv'],
            'Fewer bytes than the components' => ['value' => '7n42DGM5Tflk9n8mt7Fhc7']
        ];
    }

    public static function providerForReferenceKsuids(): array
    {
        return [
            'Smallest value'              => [
                'value'     => '000000000000000000000000000',
                'payload'   => '00000000000000000000000000000000',
                'timestamp' => 0
            ],
            'Greatest value'              => [
                'value'     => 'aWgEPTl1tmebfsQzFP4bxwgy80V',
                'payload'   => 'ffffffffffffffffffffffffffffffff',
                'timestamp' => 4294967295
            ],
            '0uk1Hbc9dQ9pxyTqJ93IUrfhdGq' => [
                'value'     => '0uk1Hbc9dQ9pxyTqJ93IUrfhdGq',
                'payload'   => '9850eeec191bf4ff26f99315ce43b0c8',
                'timestamp' => 107611700
            ],
            '0ujtsYcgvSTl8PAuAdqWYSMnLOv' => [
                'value'     => '0ujtsYcgvSTl8PAuAdqWYSMnLOv',
                'payload'   => 'b5a1cd34b5f99d1154fb6853345c9735',
                'timestamp' => 107608047
            ],
            'Smallest payload and time 1' => [
                'value'     => '000007n42DGM5Tflk9n8mt7Fhc8',
                'payload'   => '00000000000000000000000000000000',
                'timestamp' => 1
            ]
        ];
    }

    public static function providerForInvalidByteSizes(): array
    {
        return [
            'No bytes'                   => ['value' => '', 'described' => ''],
            'One byte short'             => [
                'value'     => str_repeat("\x00", 19),
                'described' => str_repeat('\000', 19)
            ],
            'One byte long'              => [
                'value'     => str_repeat("\xff", 21),
                'described' => str_repeat('\377', 21)
            ],
            'Text in place of the bytes' => [
                'value'     => '0ujtsYcgvSTl8PAuAdqWYSMnLOv',
                'described' => '0ujtsYcgvSTl8PAuAdqWYSMnLOv'
            ]
        ];
    }

    public static function providerForUnprintableKsuids(): array
    {
        return [
            'Bytes that are not UTF-8'        => ['value' => "\xff\xfe\x80", 'described' => '\377\376\200'],
            'First and last control bytes'    => ['value' => "\x00\x1f\x7f", 'described' => '\000\037\177'],
            'Terminal sequence in a new line' => ['value' => "x\n\e[31m", 'described' => 'x\n\033[31m'],
            'Newline as the last character'   => [
                'value'     => "0ujtsYcgvSTl8PAuAdqWYSMnLO\n",
                'described' => '0ujtsYcgvSTl8PAuAdqWYSMnLO\n'
            ],
            'Valid value followed by newline' => [
                'value'     => "0ujtsYcgvSTl8PAuAdqWYSMnLOv\n",
                'described' => '0ujtsYcgvSTl8PAuAdqWYSMnLOv\n'
            ]
        ];
    }

    public static function providerForInvalidPayloadSizes(): array
    {
        return [
            'Empty payload'      => [
                'payload'     => '',
                'currentSize' => 0
            ],
            'Three-byte payload' => [
                'payload'     => 'ABC',
                'currentSize' => 3
            ]
        ];
    }

    public static function providerForUnixTimesOutOfRange(): array
    {
        return [
            'Smallest integer'                  => ['unixTime' => PHP_INT_MIN],
            'One second before the Ksuid epoch' => ['unixTime' => 1399999999],
            'One second after the maximum'      => ['unixTime' => 5694967296]
        ];
    }

    public static function providerForTimestampsOutOfRange(): array
    {
        return [
            'One second before the epoch'  => ['timestamp' => -1],
            'One second after the maximum' => ['timestamp' => 4294967296]
        ];
    }
}
