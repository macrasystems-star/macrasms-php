# MacraSMS PHP SDK

Official PHP SDK for [MacraSMS](https://macrasms.com), bulk SMS for Kenyan businesses: send to one number or thousands under your own sender ID, check your credit balance and follow each message's status.

## Before you start

1. Create an account at [sms.macrasms.com](https://sms.macrasms.com/signup/) and buy credits (from KES 1 by M-Pesa or card).
2. Apply for your own sender ID on the **Sender IDs** page. Once it is approved you get an **API key** for it. The API works with your own approved sender ID, not the shared Macra one.
3. Keep the API key secret: load it from an environment variable, never commit it.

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
| 403 | `AccountSuspendedException` | The account is suspended |
| 404 | `NotFoundException` | The message does not exist or belongs to another account |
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
