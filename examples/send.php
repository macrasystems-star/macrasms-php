<?php
require __DIR__ . '/../vendor/autoload.php';

use MacraSMS\Client;
use MacraSMS\Exception\AuthenticationException;
use MacraSMS\Exception\InsufficientBalanceException;

$sms = new Client(getenv('MACRASMS_SENDER_ID'), getenv('MACRASMS_API_KEY'));
try {
    $r = $sms->send('0712345678', 'Your order is ready for collection.');
    echo "Queued message {$r['message_id']}, credits left: {$r['balance_remaining']}\n";
    $r = $sms->send(['0712345678', '0722000111'], 'Reminder: members meeting on Saturday at 10am.');
    echo "Bulk message {$r['message_id']} to {$r['total_recipients']} people\n";
} catch (InsufficientBalanceException $e) {
    echo 'Top up first. Needed ' . $e->getRequired() . ' credits, have ' . $e->getAvailable() . "\n";
} catch (AuthenticationException $e) {
    echo "Check your sender ID and API key\n";
}
