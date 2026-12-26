# Ksuid

[![License](https://img.shields.io/badge/license-MIT-green)](https://github.com/tiny-blocks/ksuid/blob/main/LICENSE)

* [Overview](#overview)
* [Installation](#installation)
* [How to use](#how-to-use)
    + [Creating a Ksuid](#creating-a-ksuid)
    + [Reading a Ksuid](#reading-a-ksuid)
    + [Inspecting a Ksuid](#inspecting-a-ksuid)
    + [Comparing](#comparing)
    + [JSON](#json)
* [License](#license)
* [Contributing](#contributing)

## Overview

Creates and reads [KSUIDs](https://github.com/segmentio/ksuid), globally unique identifiers that sort by creation time.
Each one holds a timestamp in seconds and 16 random bytes, written as 27 characters that any other implementation of the
format can read.

The order is exact to the second. Two identifiers created in the same second have no defined order.

## Installation

```bash
composer require tiny-blocks/ksuid
```

## How to use

### Creating a Ksuid

`random()` creates an identifier from the current time and cryptographically secure random bytes.

```php
<?php

declare(strict_types=1);

use TinyBlocks\Ksuid\Ksuid;

$ksuid = Ksuid::random();

echo $ksuid->value(); # 2QzPUGEaAKHhVcQYrqQodbiZat1
```

| Method                     | Creates a Ksuid from                       | Raises                                      |
|----------------------------|--------------------------------------------|---------------------------------------------|
| `random()`                 | The current time and random bytes.         | `TimestampOutOfRange`                       |
| `fromPayload(value)`       | The text of a Ksuid, 27 Base62 characters. | `InvalidKsuid`                              |
| `fromTimestamp(value)`     | A timestamp and random bytes.              | `TimestampOutOfRange`                       |
| `from(payload, timestamp)` | 16 raw bytes and a timestamp.              | `InvalidPayloadSize`, `TimestampOutOfRange` |

A timestamp is not a Unix time. It counts the seconds since the Ksuid epoch, so subtract `1400000000` from a Unix time
before passing it. It has 32 bits and covers from May 2014 to June 2150. The exceptions are in
`TinyBlocks\Ksuid\Exceptions`.

### Reading a Ksuid

`fromPayload()` reads back the text of a stored or received identifier.

```php
<?php

declare(strict_types=1);

use TinyBlocks\Ksuid\Ksuid;

$ksuid = Ksuid::fromPayload(value: '2QzPUGEaAKHhVcQYrqQodbiZat1');

$ksuid->value();         # 2QzPUGEaAKHhVcQYrqQodbiZat1
$ksuid->payload();       # 464932c1194da98e752145d72b8f0aab
$ksuid->unixTime();      # 1686353450
$ksuid->timestamp();     # 286353450
strlen($ksuid->bytes()); # 20
```

`toString()` returns the same text as `value()`. `bytes()` returns the raw binary form.

Anyone who has the text can read the creation time. The text is also case-sensitive, so store it in a column with a
case-sensitive binary collation, otherwise the database does not keep its order.

### Inspecting a Ksuid

`inspectFrom()` returns the components of a text as an array, with the time in the default timezone of PHP. It raises
`InvalidKsuidForInspection` when the text is not a Ksuid.

```php
<?php

declare(strict_types=1);

use TinyBlocks\Ksuid\Ksuid;

date_default_timezone_set('America/Sao_Paulo');

$components = Ksuid::inspectFrom(ksuid: '2QzPUGEaAKHhVcQYrqQodbiZat1');

$components['time'];      # 2023-06-09 20:30:50 -0300 -03
$components['payload'];   # 464932c1194da98e752145d72b8f0aab
$components['timestamp']; # 286353450
```

### Comparing

Two instances are equal when they hold the same timestamp and payload. Equal instances have the same `hashCode()`.

```php
<?php

declare(strict_types=1);

use TinyBlocks\Ksuid\Ksuid;

$ksuid = Ksuid::random();

$ksuid->equals(other: Ksuid::fromPayload(value: $ksuid->value())); # true
$ksuid->equals(other: Ksuid::random());                            # false
```

### JSON

`json_encode()` writes a Ksuid as its text. [tiny-blocks/mapper](https://github.com/tiny-blocks/mapper), when installed,
writes the same text and reads it back.

```php
<?php

declare(strict_types=1);

use TinyBlocks\Ksuid\Ksuid;

$ksuid = Ksuid::fromPayload(value: '2QzPUGEaAKHhVcQYrqQodbiZat1');

json_encode(['id' => $ksuid]); # {"id":"2QzPUGEaAKHhVcQYrqQodbiZat1"}
```

## License

**Ksuid** is licensed under [MIT](LICENSE).

## Contributing

Please follow the [contributing guidelines](https://github.com/tiny-blocks/.github/blob/main/CONTRIBUTING.md) to
contribute to the project.
