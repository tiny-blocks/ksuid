# Ksuid

[![License](https://img.shields.io/badge/license-MIT-green)](https://github.com/tiny-blocks/ksuid/blob/main/LICENSE)

* [Overview](#overview)
* [Installation](#installation)
* [How to use](#how-to-use)
    + [Creating a Ksuid](#creating-a-ksuid)
    + [Inspecting a Ksuid](#inspecting-a-ksuid)
    + [Comparing Ksuids](#comparing-ksuids)
    + [Writing and reading a Ksuid](#writing-and-reading-a-ksuid)
* [FAQ](#faq)
* [License](#license)
* [Contributing](#contributing)

## Overview

Ksuid stands for [K-Sortable Unique Identifier](https://www.twilio.com/en-us/blog/developers/a-brief-history-of-the-uuid).
It's a way to generate globally unique IDs which are partially chronologically sortable.

The text of a `Ksuid` has 27 characters and is compatible with the other implementations of the format.

## Installation

```bash
composer require tiny-blocks/ksuid
```

## How to use

The library exposes a concrete implementation through the `Ksuid` class.

### Creating a Ksuid

With the `random` method, a new instance of type `Ksuid` is created from a timestamp (_current unix timestamp - EPOCH_)
and a payload (_cryptographically secure pseudo-random bytes_).

```php
<?php

declare(strict_types=1);

use TinyBlocks\Ksuid\Ksuid;

$ksuid = Ksuid::random();

$ksuid->value();     # 2QzPUGEaAKHhVcQYrqQodbiZat1
$ksuid->payload();   # 464932c1194da98e752145d72b8f0aab
$ksuid->unixTime();  # 1686353450
$ksuid->timestamp(); # 286353450
```

You can also choose from other factory models.

```php
Ksuid::from(payload: hex2bin('9850EEEC191BF4FF26F99315CE43B0C8'), timestamp: 286235327);

Ksuid::fromPayload(value: '0o5Fs0EELR0fUjHjbCnEtdUwQe3');

Ksuid::fromTimestamp(value: 286235327);
```

A timestamp counts the seconds since the Ksuid epoch, which is 1400000000 in Unix time. It has 32 bits, so it covers the
dates from May 2014 to June 2150, and a value outside that range raises `TimestampOutOfRange`.

`fromPayload` reads the text of a `Ksuid`. It accepts exactly 27 characters of the Base62 alphabet, up to
`aWgEPTl1tmebfsQzFP4bxwgy80V`, and raises `InvalidKsuid` for anything else.

### Inspecting a Ksuid

You can inspect the components used to create a `Ksuid`, using the `inspectFrom` method.

```php
$ksuid = Ksuid::inspectFrom(ksuid: '2QzPUGEaAKHhVcQYrqQodbiZat1');
```

This will output the following array, with the time written in the default time zone of the runtime (here,
`America/Sao_Paulo`):

```php
[
    'time'      => '2023-06-09 20:30:50 -0300 -03',
    'payload'   => '464932c1194da98e752145d72b8f0aab',
    'timestamp' => 286353450
]
```

A text that is not a `Ksuid` raises `InvalidKsuidForInspection`.

### Comparing Ksuids

Two instances are equal when they hold the same timestamp and payload. Equal instances share the same `hashCode()`.

```php
<?php

declare(strict_types=1);

use TinyBlocks\Ksuid\Ksuid;

$ksuid = Ksuid::random();

$ksuid->equals(other: Ksuid::random());                            # false
$ksuid->equals(other: Ksuid::fromPayload(value: $ksuid->value())); # true
```

### Writing and reading a Ksuid

`value()`, `toString()` and `json_encode` give the same text, which `fromPayload` reads back.

```php
json_encode(['id' => Ksuid::fromPayload(value: '2QzPUGEaAKHhVcQYrqQodbiZat1')]); # {"id":"2QzPUGEaAKHhVcQYrqQodbiZat1"}
```

[tiny-blocks/mapper](https://github.com/tiny-blocks/mapper) also writes a `Ksuid` as that text and reads it back. The
library declares this with an attribute, so it does not require the mapper.

## FAQ

### 01. Why does a stored Ksuid show a date about 44 years in the future?

It was created by `random()` in one of the versions from 1.3.1 to 2.0.5, which stored the Unix time without subtracting
the Ksuid epoch. Its real date is `unixTime() - 1400000000`. Such a `Ksuid` also sorts after the ones created today.

The [upgrade guide](https://github.com/tiny-blocks/ksuid/blob/main/UPGRADE.md) explains how to recognize them and what
to do when a cursor or an index depends on the order.

## License

Ksuid is licensed under [MIT](LICENSE).

## Contributing

Please follow the [contributing guidelines](https://github.com/tiny-blocks/.github/blob/main/CONTRIBUTING.md) to
contribute to the project.
