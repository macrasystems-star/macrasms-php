<?php
require __DIR__ . '/../vendor/autoload.php';

$sms = new MacraSMS\Client(getenv('MACRASMS_SENDER_ID'), getenv('MACRASMS_API_KEY'));
echo 'Credits left: ' . $sms->balance() . "\n";
if (isset($argv[1])) {
    $st = $sms->messageStatus((int) $argv[1]);
    echo "{$st['status']}: sent to {$st['successful_count']} of {$st['total_recipients']}\n";
}
