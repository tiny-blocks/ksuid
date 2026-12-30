# Ksuid

[![License](https://img.shields.io/badge/license-MIT-green)](https://github.com/tiny-blocks/ksuid/blob/main/LICENSE)

* [Overview](#overview)
* [Installation](#installation)
* [How to use](#how-to-use)
    + [Creating](#creating)
        - [random](#random)
        - [fromString](#fromstring)
        - [fromBytes](#frombytes)
        - [fromUnixSeconds](#fromunixseconds)
        - [fromTimestamp](#fromtimestamp)
        - [from](#from)
    + [Reading](#reading)
        - [Accessors](#accessors)
        - [inspectFrom](#inspectfrom)
    + [Comparing](#comparing)
        - [equals](#equals)
        - [hashCode](#hashcode)
    + [Converting](#converting)
        - [value and toString](#value-and-tostring)
        - [toJson](#tojson)
        - [JSON](#json)
* [FAQ](#faq)
* [License](#license)
* [Contributing](#contributing)

## Overview

Creates and reads [KSUIDs](https://github.com/segmentio/ksuid), globally unique identifiers that sort by creation time.
Each one holds a timestamp in seconds and 16 random bytes, written as 27 characters that any other implementation of the
format can read.

The order is exact to the second. Two identifiers created in the same second have no defined order.

Documentation: [tiny-blocks.github.io/ksuid](https://tiny-blocks.github.io/ksuid/)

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

$ksuid->value();    # 2QzPUGEaAKHhVcQYrqQodbiZat1
$ksuid->toUnixSeconds(); # 1686353450

$stored = Ksuid::fromString(value: $ksuid->value());

$stored->equals(other: $ksuid); # true
```

The short examples below use the same imports.

### Creating

#### random

Creates an identifier from the current time and cryptographically secure random bytes.

Raises `TinyBlocks\Ksuid\Exceptions\TimestampOutOfRange` when the clock is outside the range of a
[timestamp](#fromtimestamp).

#### fromString

Reads the text of a stored or received identifier. `tryFromString` does the same, and returns `null` where this one
raises.

```php
Ksuid::fromString(value: '2QzPUGEaAKHhVcQYrqQodbiZat1')->timestamp(); # 286353450
```

Raises `InvalidKsuid` when the text is not made of 27 digits and letters, or is greater than the last Ksuid,
`aWgEPTl1tmebfsQzFP4bxwgy80V`.

#### fromBytes

Reads the 20 raw bytes that `toBytes` returns.

```php
$ksuid = Ksuid::random();
Ksuid::fromBytes(value: $ksuid->toBytes())->equals(other: $ksuid); # true
```

Raises `InvalidKsuid` when the value does not have 20 bytes, the number in `Ksuid::RAW_SIZE`.

#### fromUnixSeconds

Creates an identifier from a Unix time in seconds and random bytes. Use it to give an existing record an identifier that
sorts by the date of the record.

```php
Ksuid::fromUnixSeconds(value: 1686353450)->toUnixSeconds(); # 1686353450
```

Raises `TimestampOutOfRange` for the reason given in [fromTimestamp](#fromtimestamp).

#### fromTimestamp

Creates an identifier from a timestamp and random bytes.

```php
Ksuid::fromTimestamp(value: 286353450)->toUnixSeconds(); # 1686353450
```

**A timestamp is not a Unix time.** It counts the seconds since the Ksuid epoch, which is `1400000000` in Unix time.

Raises `TimestampOutOfRange` when the timestamp does not fit in 32 bits, which cover from May 2014 to June 2150.

#### from

Creates an identifier from 16 raw bytes and a [timestamp](#fromtimestamp). The same input always gives the same
identifier.

```php
Ksuid::from(payload: hex2bin('9850eeec191bf4ff26f99315ce43b0c8'), timestamp: 286235327)->value();
# 2QvY46RV48o24bvF0IrbQrgdCmm
```

Raises `InvalidPayloadSize` when the payload does not have 16 bytes, and `TimestampOutOfRange` for the reason given
in [fromTimestamp](#fromtimestamp).

### Reading

#### Accessors

The examples come from the identifier `2QzPUGEaAKHhVcQYrqQodbiZat1`.

| Method          | Returns                                              | Example                            |
|-----------------|------------------------------------------------------|------------------------------------|
| `toUnixSeconds` | The creation time, in seconds of Unix time.          | `1686353450`                       |
| `timestamp`     | The creation time, in seconds since the Ksuid epoch. | `286353450`                        |
| `payload`       | The random bytes, in hexadecimal.                    | `464932c1194da98e752145d72b8f0aab` |
| `toBytes`       | The 20 raw bytes, timestamp first.                   | Binary data.                       |

Anyone who has the identifier can read its creation time.

#### inspectFrom

Returns the parts of a text as an array, to look at an identifier by hand. The time is in the default timezone of PHP.

```php
date_default_timezone_set('America/Sao_Paulo');
Ksuid::inspectFrom(ksuid: '2QzPUGEaAKHhVcQYrqQodbiZat1')['time']; # 2023-06-09 20:30:50 -0300 -03
```

The other keys are `payload` and `timestamp`, as in the [accessors](#accessors).

Raises `InvalidKsuidForInspection` when the text is not a Ksuid.

### Comparing

#### equals

Tells whether two identifiers have the same timestamp and payload.

```php
$ksuid = Ksuid::random();
$ksuid->equals(other: Ksuid::random()); # false
```

#### hashCode

Returns the same text for equal identifiers. Use it as an array key, or to compare a Ksuid inside a
[value object](https://github.com/tiny-blocks/value-object).

```php
$ksuid = Ksuid::random();
$ksuid->hashCode() === Ksuid::fromString(value: $ksuid->value())->hashCode(); # true
```

### Converting

#### value and toString

Both return the text, which always has 27 characters, the number in `Ksuid::ENCODED_SIZE`. So does a cast to string.

```php
strlen(Ksuid::fromTimestamp(value: 0)->value()); # 27
```

#### toJson

Returns the text between quotes, as `json_encode` writes it.

```php
Ksuid::fromString(value: '2QzPUGEaAKHhVcQYrqQodbiZat1')->toJson(); # "2QzPUGEaAKHhVcQYrqQodbiZat1"
```

#### JSON

`json_encode` writes a Ksuid as its text. [tiny-blocks/mapper](https://github.com/tiny-blocks/mapper), which is not
required, writes the same text and reads it back through [fromString](#fromstring).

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

## FAQ

### 01. How should a Ksuid be stored?

Store the text of `value` in a column of 27 characters with a case-sensitive binary collation, such as `ascii_bin` in
MySQL. With another collation, two identifiers that differ only in letter case look the same, and the order by creation
time is lost.

To save space, store the result of `toBytes` in a binary column of 20 bytes, which sorts in the same way, and read it
back with [fromBytes](#frombytes).

## License

**Ksuid** is licensed under [MIT](LICENSE).

## Contributing

Please follow the [contributing guidelines](https://github.com/tiny-blocks/.github/blob/main/CONTRIBUTING.md) to
contribute to the project.
