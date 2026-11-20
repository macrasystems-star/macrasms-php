<?php
require __DIR__ . '/../vendor/autoload.php';

use MacraSMS\Client;

$sms = new Client(getenv('MACRASMS_SENDER_ID'), getenv('MACRASMS_API_KEY'));
$code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
$text = "Your verification code is $code. It expires in 10 minutes.";
echo 'This SMS uses ' . Client::segments($text) . " credit(s) per recipient\n";
$sms->send('0712345678', $text);
