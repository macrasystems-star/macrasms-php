# MacraSMS PHP SDK

Official PHP SDK for [MacraSMS](https://macrasms.com), bulk SMS for Kenyan businesses: send to one number or thousands under your own sender ID, check your credit balance and follow each message's status.

## Before you start

1. Create an account at [sms.macrasms.com](https://sms.macrasms.com/signup/) and buy credits (from KES 1 by M-Pesa or card).
2. Apply for your own sender ID on the **Sender IDs** page. Once it is approved you get an **API key** for it. The API works with your own approved sender ID, not the shared Macra one.
3. Want to try it first? Use your free sandbox test key (see [Testing with the sandbox](#testing-with-the-sandbox)); no sender ID or credits needed.
4. Keep the API key secret: load it from an environment variable, never commit it.

## Install

```bash
composer config repositories.macrasms vcs https://github.com/macrasystems-star/macrasms-php
composer require macrasms/macrasms-php
```

PHP 7.4 or newer with the curl, json and mbstring extensions.

## Quick start

```php
require 'vendor/autoload.php';

$sms = new MacraSMS\Client(getenv('MACRASMS_SENDER_ID'), getenv('MACRASMS_API_KEY'));

$result = $sms->send('0712345678', 'Your order is ready for collection.');
echo $result['message_id'], ' ', $result['balance_remaining'];

// Many recipients at once
$sms->send(['0712345678', '0722000111'], 'Members meeting on Saturday at 10am.');

echo $sms->balance();                                         // credits left
echo $sms->messageStatus($result['message_id'])['status'];
```

## Scheduling messages

Pass a third argument to send later instead of now: a `DateTimeInterface`, a Unix timestamp, or a string such as `'2026-12-25 09:30'` (Kenya time). It must be at least 2 minutes and at most 90 days ahead. Credits are taken when you schedule and returned if you cancel before the send time.

```php
$when = new DateTimeImmutable('2026-12-25 09:30', new DateTimeZone('Africa/Nairobi'));
$r = $sms->send('0712345678', 'Happy holidays from MYCOMPANY!', $when);
echo $r['schedule_id'], ' ', $r['send_at'];       // 412 2026-12-25T09:30:00+03:00 (no message_id yet)

$s = $sms->scheduled($r['schedule_id']);          // status: scheduled, queued, cancelled or failed
$list = $sms->listScheduled();                    // ['upcoming' => [...], 'recent' => [...]]
$sms->cancelScheduled($r['schedule_id']);         // credits come back; ConflictException if it already went out
```

Once a scheduled message goes out its status becomes `queued` and `message_ids` lists the messages to follow with `messageStatus()`. Messages sent as the shared `Macra` sender ID can only be scheduled between 6:00am and 6:00pm Kenya time.

## Testing with the sandbox

Every MacraSMS account has a free **test key** (it starts with `test_`) on the [Developer Sandbox](https://sms.macrasms.com/sandbox/) page, available right after sign up, before your sender ID is approved. Use it in place of your API key: this library works exactly the same, but no SMS is sent and no real credit is used. Test sends come out of a separate sandbox balance of 1,000 credits that you can reset at any time, and you can use any sender ID of 3 to 11 letters or numbers.

```php
$sms = new MacraSMS\Client('MYCOMPANY', getenv('MACRASMS_TEST_KEY'));   // test_...
$result = $sms->send(['0712345678', '254700000001'], 'Testing my integration');
// a few seconds later: $sms->messageStatus($result['message_id'])['status'] === 'partial'
```

| Test number | Result |
|---|---|
| `254700000001` | This recipient fails (alone: `failed`, with others: `partial`) |
| `254700000402` | Refused with 402, raises the insufficient balance error |
| `254700000429` | Refused with 429, raises the rate limit error |
| Any other number | Succeeds, status becomes `sent` after about 3 seconds |

To go live, swap the test key for the API key of your approved sender ID. Details: [API docs, Sandbox](https://macrasms.com/api-docs/#sandbox).

## Handling errors

```php
use MacraSMS\Exception\InsufficientBalanceException;
use MacraSMS\Exception\AuthenticationException;
use MacraSMS\Exception\RateLimitException;

try {
    $sms->send('0712345678', 'Hello');
} catch (InsufficientBalanceException $e) {
    echo 'Top up: need ' . $e->getRequired() . ', have ' . $e->getAvailable();
} catch (AuthenticationException $e) {
    echo 'Check the sender ID and API key';
} catch (RateLimitException $e) {
    echo 'Retry in ' . $e->getRetryAfter() . ' seconds';
}
```

## Errors

| HTTP | PHP error | Meaning |
|---|---|---|
| 400 | `ValidationException` | A required value is missing or invalid |
| 401 | `AuthenticationException` | The sender ID and API key do not match an approved sender ID |
| 402 | `InsufficientBalanceException` | Not enough credits (includes the credits required and available) |
| 403 | `AccountSuspendedException` | The account is suspended, or a `Macra` sender ID message is outside 6:00am to 6:00pm |
| 404 | `NotFoundException` | The message (or scheduled message) does not exist or belongs to another account |
| 409 | `ConflictException` | The scheduled message already went out or was already cancelled |
| 429 | `RateLimitException` | Too many requests; wait the number of seconds given |
| other | `ApiException` | Any other API or network problem |

## Credits and message length

One SMS holds up to 160 characters. Longer messages are sent in parts of 153 characters and each part uses one credit per recipient. Messages with emoji or characters outside the standard SMS alphabet hold 70 characters, or 67 per part. `MacraSMS\\Client::segments($text)` tells you how many parts a message will use before you send it.

## Message status

`pending` means queued, then `sent`, `partial` (some recipients failed) or `failed`. Messages are usually sent within seconds.

## Links

- API documentation: https://macrasms.com/api-docs/
- Pricing and sign up: https://macrasms.com
- Support: info@macrasystems.com

## Licence

MIT, Copyright (c) 2026 Macra Systems Ltd.

## Running the tests

```bash
php tests/run.php
```
