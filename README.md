# Ksuid

[![License](https://img.shields.io/badge/license-MIT-green)](https://github.com/tiny-blocks/ksuid/blob/main/LICENSE)

* [Overview](#overview)
* [Installation](#installation)
* [How to use](#how-to-use)
    + [Ksuid](#ksuid-1)
* [FAQ](#faq)
* [License](#license)
* [Contributing](#contributing)

## Overview

[Ksuid](https://tiny-blocks.github.io/ksuid/) creates and reads [KSUIDs](https://github.com/segmentio/ksuid), globally
unique identifiers that sort by creation time. Each one holds a timestamp in seconds and 16 random bytes, written as 27
characters that any other implementation of the format can read.

The order is exact to the second. Two identifiers created in the same second have no defined order.

## Installation

```bash
composer require tiny-blocks/ksuid
```

## How to use

Create an identifier with `random`, store its text, and read it back with `fromString`.

```php
<?php

declare(strict_types=1);

use TinyBlocks\Ksuid\Ksuid;

$ksuid = Ksuid::random();

# A text such as 2QzPUGEaAKHhVcQYrqQodbiZat1.
$text = $ksuid->value();

$stored = Ksuid::fromString(value: $text);

$stored->equals(other: $ksuid); # true
```

The short examples below use the same import.

The exceptions are in `TinyBlocks\Ksuid\Exceptions`.

### Ksuid

An immutable identifier. Its text and its raw bytes sort by the creation time, and anyone who has the identifier can
read that time.

A cast to string gives the text of [Ksuid::value](#ksuidvalue), and `json_encode` writes the same text.

#### Ksuid::random

Creates an identifier from the current time and cryptographically secure random bytes.

```php
strlen(Ksuid::random()->value()); # 27
```

Raises `TimestampOutOfRange` when the clock is outside the range given in [Ksuid::fromTimestamp](#ksuidfromtimestamp).

#### Ksuid::fromString

Creates an identifier from the text of a stored or received one.

```php
Ksuid::fromString(value: '2QzPUGEaAKHhVcQYrqQodbiZat1')->timestamp(); # 286353450
```

Raises `InvalidKsuid` when the text is not made of 27 digits and ASCII letters, or is greater than the last Ksuid,
`aWgEPTl1tmebfsQzFP4bxwgy80V`.

#### Ksuid::tryFromString

Creates an identifier from a text, and returns `null` where [Ksuid::fromString](#ksuidfromstring) raises.

```php
Ksuid::tryFromString(value: 'not a ksuid'); # null
```

#### Ksuid::fromPayload

Does the same as [Ksuid::fromString](#ksuidfromstring). In spite of its name, it takes the text of the whole identifier,
and not a payload. For a payload, use [Ksuid::from](#ksuidfrom).

```php
Ksuid::fromPayload(value: '2QzPUGEaAKHhVcQYrqQodbiZat1')->toUnixSeconds(); # 1686353450
```

Raises `InvalidKsuid` for the same texts.

#### Ksuid::fromBytes

Creates an identifier from the 20 raw bytes that [Ksuid::toBytes](#ksuidtobytes) returns.

```php
$ksuid = Ksuid::random();
Ksuid::fromBytes(value: $ksuid->toBytes())->equals(other: $ksuid); # true
```

Raises `InvalidKsuid` when the value does not have 20 bytes, the number in `Ksuid::RAW_SIZE`.

#### Ksuid::fromUnixSeconds

Creates an identifier from a Unix time in seconds and random bytes. Use it to give an existing record an identifier that
sorts by the date of the record.

```php
Ksuid::fromUnixSeconds(value: 1686353450)->toUnixSeconds(); # 1686353450
```

Raises `TimestampOutOfRange` when the time is outside the range given in [Ksuid::fromTimestamp](#ksuidfromtimestamp).

#### Ksuid::fromTimestamp

Creates an identifier from a timestamp and random bytes.

```php
Ksuid::fromTimestamp(value: 286353450)->toUnixSeconds(); # 1686353450
```

**A timestamp is not a Unix time.** It counts the seconds since the Ksuid epoch, which is `1400000000` in Unix time.

Raises `TimestampOutOfRange` when the timestamp does not fit in 32 bits, which cover from May 2014 to June 2150.

#### Ksuid::from

Creates an identifier from 16 raw bytes and a timestamp, which counts as in [Ksuid::fromTimestamp](#ksuidfromtimestamp).
The same input always gives the same identifier.

```php
$payload = hex2bin('9850eeec191bf4ff26f99315ce43b0c8');
Ksuid::from(payload: $payload, timestamp: 286235327)->value(); # 2QvY46RV48o24bvF0IrbQrgdCmm
```

Raises `InvalidPayloadSize` when the payload does not have 16 bytes, and `TimestampOutOfRange` as
[Ksuid::fromTimestamp](#ksuidfromtimestamp) does.

#### Ksuid::inspectFrom

Returns the parts of a text as an array, to look at an identifier by hand. The time is in the default timezone of PHP.

```php
date_default_timezone_set('America/Sao_Paulo');
Ksuid::inspectFrom(ksuid: '2QzPUGEaAKHhVcQYrqQodbiZat1')['time']; # 2023-06-09 20:30:50 -0300 -03
```

The other keys are `payload` and `timestamp`, with the values of [Ksuid::payload](#ksuidpayload) and
[Ksuid::timestamp](#ksuidtimestamp).

Raises `InvalidKsuidForInspection` when the text is not a Ksuid.

#### Ksuid::timestamp

Returns the creation time, in seconds since the Ksuid epoch.

```php
Ksuid::fromString(value: '2QzPUGEaAKHhVcQYrqQodbiZat1')->timestamp(); # 286353450
```

#### Ksuid::payload

Returns the 16 random bytes, in hexadecimal.

```php
Ksuid::fromString(value: '2QzPUGEaAKHhVcQYrqQodbiZat1')->payload(); # 464932c1194da98e752145d72b8f0aab
```

#### Ksuid::equals

Tells whether two identifiers have the same timestamp and payload.

```php
$ksuid = Ksuid::random();
$ksuid->equals(other: Ksuid::random()); # false
```

#### Ksuid::hashCode

Returns the same text for equal identifiers. Use it as an array key, or to compare a Ksuid inside a
[value object](https://github.com/tiny-blocks/value-object).

```php
$ksuid = Ksuid::random();
$ksuid->hashCode() === Ksuid::fromString(value: $ksuid->value())->hashCode(); # true
```

#### Ksuid::value

Returns the text, which always has 27 characters, the number in `Ksuid::ENCODED_SIZE`.

```php
strlen(Ksuid::fromTimestamp(value: 0)->value()); # 27
```

#### Ksuid::toString

Returns the same text as [Ksuid::value](#ksuidvalue).

```php
Ksuid::fromString(value: '2QzPUGEaAKHhVcQYrqQodbiZat1')->toString(); # 2QzPUGEaAKHhVcQYrqQodbiZat1
```

#### Ksuid::toUnixSeconds

Returns the creation time, in seconds of Unix time.

```php
Ksuid::fromString(value: '2QzPUGEaAKHhVcQYrqQodbiZat1')->toUnixSeconds(); # 1686353450
```

#### Ksuid::toBytes

Returns the 20 raw bytes, timestamp first. They are binary data, and [Ksuid::fromBytes](#ksuidfrombytes) reads them
back.

```php
strlen(Ksuid::random()->toBytes()); # 20
```

#### Ksuid::toJson

Returns the text between quotes, as `json_encode` writes it.

```php
Ksuid::fromString(value: '2QzPUGEaAKHhVcQYrqQodbiZat1')->toJson(); # "2QzPUGEaAKHhVcQYrqQodbiZat1"
```

## FAQ

### 01. How should a Ksuid be stored?

Store the text of `value` in a column of 27 characters with a case-sensitive binary collation, such as `ascii_bin` in
MySQL. With another collation, two identifiers that differ only in letter case look the same, and the order by creation
time is lost.

To save space, store the result of `toBytes` in a binary column of 20 bytes, which sorts in the same way, and read it
back with [Ksuid::fromBytes](#ksuidfrombytes).

### 02. How is an object with a Ksuid read from JSON?

With [tiny-blocks/mapper](https://github.com/tiny-blocks/mapper), which is not required. It writes the same text as
`json_encode`, and reads it back through [Ksuid::fromString](#ksuidfromstring).

```php
<?php

declare(strict_types=1);

use TinyBlocks\Ksuid\Ksuid;
use TinyBlocks\Mapper\Mapper;

final readonly class Order
{
    public function __construct(public Ksuid $id)
    {
    }
}

$order = new Order(id: Ksuid::fromString(value: '2QzPUGEaAKHhVcQYrqQodbiZat1'));

json_encode($order); # {"id":"2QzPUGEaAKHhVcQYrqQodbiZat1"}

$stored = Mapper::create()->toObject(type: Order::class, source: '{"id":"2QzPUGEaAKHhVcQYrqQodbiZat1"}');

$stored->id->equals(other: $order->id); # true
```

## License

**Ksuid** is licensed under [MIT](LICENSE).

## Contributing

Please follow the [contributing guidelines](https://github.com/tiny-blocks/.github/blob/main/CONTRIBUTING.md) to
contribute to the project.
