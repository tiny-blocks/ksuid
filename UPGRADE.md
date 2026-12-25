# Upgrade from 2.x to 3.0

No class, method or parameter was removed or renamed. The major version marks one change: the identifiers created by
`Ksuid::random()` now carry the real date, so they sort before the ones that the previous versions created.

## What changed

| Subject                               | 2.x                                                                      | 3.0                                                      |
|---------------------------------------|--------------------------------------------------------------------------|----------------------------------------------------------|
| Date of `random()`                    | About 44 years in the future.                                            | The current time.                                        |
| Text that is not a `Ksuid`            | Read as another `Ksuid`, or refused with one of three errors.            | `fromPayload` raises `InvalidKsuid`.                     |
| Text that is not a `Ksuid`, inspected | Refused with `InvalidKsuidForInspection` only when its length was wrong. | `inspectFrom` always raises `InvalidKsuidForInspection`. |
| Timestamp outside 32 bits             | Accepted, and written as another timestamp.                              | Raises `TimestampOutOfRange`.                            |
| `json_encode` of a `Ksuid`            | `{}`                                                                     | The text of 27 characters.                               |
| A `Ksuid` in `tiny-blocks/mapper`     | The private structure, with raw bytes that JSON cannot carry.            | The text of 27 characters.                               |

## Identifiers with a shifted date

A `Ksuid` stores the seconds since its own epoch, which is 1400000000 in Unix time. The versions from 1.3.1 to 2.0.5
stored the Unix time itself in `random()`, so `unixTime()` and `inspectFrom()` return a date that is 1400000000 seconds
late. The versions up to 1.3.0 were correct, and so is version 3.0.

The stored identifiers stay valid and unique. The library reads them as they are and does not correct them.

### How to recognize one

Every shifted identifier has a `unixTime()` greater than 3000000000 (24 January 2065), and `random()` in version 3.0
does not reach that value before that date. Its real date is `unixTime() - 1400000000`.

```php
<?php

declare(strict_types=1);

use TinyBlocks\Ksuid\Ksuid;

$ksuid = Ksuid::fromPayload(value: 'F180ppsq6kWdLyNZU9nzEGZEZUR');

$createdAt = $ksuid->unixTime() > 3000000000
    ? ($ksuid->unixTime() - 1400000000)
    : $ksuid->unixTime();

echo date('Y-m-d', $createdAt); # 2025-12-16
```

If your code already subtracts 1400000000 from `unixTime()`, subtract it only from the shifted identifiers from now on.

If your code avoided `random()` and called `fromTimestamp(value: (time() - 1400000000))`, its identifiers were always
correct and nothing changes for them. If it passed a full Unix time to `from` or `fromTimestamp`, those identifiers are
shifted in the same way, in every version, and the call needs the subtraction.

## Cursors and indexes ordered by the identifier

A new identifier sorts before every shifted one, and this lasts until about 2069. Check each place that orders by the
identifier, or compares one with another:

- **A cursor that asks for what comes after the last identifier read** does not find the new rows. Read the remaining
  shifted rows first, and then order by a column with the creation time, using the identifier only to break ties.
- **A list with the newest first** shows the shifted rows above the new ones. Order it by the creation time as well.
- **A primary key or an index** stays correct, because the order inside it has no meaning for the database. New rows
  enter the index before the shifted ones, in sequence.
- **Several applications that write to the same table** should move to version 3.0 together. While both versions write,
  their identifiers do not sort with each other.

When there is no column with the creation time, fill one from the real date shown above.

### Rewriting the stored identifiers

The other way is to correct the stored identifiers, which restores a single order:

```php
<?php

declare(strict_types=1);

use TinyBlocks\Ksuid\Ksuid;

$shifted = Ksuid::fromPayload(value: 'F180ppsq6kWdLyNZU9nzEGZEZUR');

$corrected = Ksuid::from(
    payload: hex2bin($shifted->payload()),
    timestamp: ($shifted->timestamp() - 1400000000)
);

echo $corrected->value(); # 36vUB9xFTeCIinGnBqnWMVU2Jj9
```

The result is a different identifier. Do this only when you can change every reference to it at the same time: foreign
keys, links already sent, and messages already published.

## Exceptions

`fromPayload` used to raise `InvalidPayloadSize`, `InvalidDecoding` from `tiny-blocks/encoder`, or a `TypeError`,
depending on the text. It now raises `TinyBlocks\Ksuid\Exceptions\InvalidKsuid` in every case. `from` still raises
`InvalidPayloadSize` for a payload that does not have 16 bytes. Every exception of the library extends
`RuntimeException`.

A text shorter than 27 characters is refused, even when only the zeros on the left are missing. Pad it before reading:

```php
Ksuid::fromPayload(value: str_pad($text, Ksuid::ENCODED_SIZE, '0', STR_PAD_LEFT));
```

## The form written by tiny-blocks/mapper

`tiny-blocks/mapper` used to write a `Ksuid` as an array with its raw `payload` and its `timestamp`. It now writes the
text, and reads only the text. Convert an array that was stored in the old form before the mapper reads it:

```php
Ksuid::from(payload: $stored['payload'], timestamp: $stored['timestamp'])->value();
```
