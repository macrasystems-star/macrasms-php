<?php
// Dependency free test runner: php tests/run.php
declare(strict_types=1);
spl_autoload_register(function ($c) {
    $f = __DIR__ . '/../src/' . str_replace('\\', '/', substr($c, strlen('MacraSMS\\'))) . '.php';
    if (strpos($c, 'MacraSMS\\') === 0 && is_file($f)) { require $f; }
});
use MacraSMS\Client;
use MacraSMS\Exception as E;

$fails = 0; $n = 0;
function check(bool $ok, string $name): void { global $fails, $n; $n++; if (!$ok) { $fails++; echo "FAIL: $name\n"; } }
function fake(int $status, array $body, array &$seen): callable {
    return function ($method, $url, $headers, $payload) use ($status, $body, &$seen) {
        $seen[] = compact('method', 'url', 'headers', 'payload');
        return [$status, json_encode($body)];
    };
}

$ok = ['success' => true, 'message_id' => 7, 'status' => 'pending', 'sender_id' => 'TEST', 'total_recipients' => 2,
       'segments_per_message' => 1, 'credits_deducted' => 2, 'balance_remaining' => 98];
$seen = [];
$r = (new Client('TEST', 'k1', ['transport' => fake(200, $ok, $seen)]))->send(['0712345678', '0722000111'], 'Hi');
check($seen[0]['method'] === 'POST' && $seen[0]['url'] === 'https://sms.macrasms.com/api/v1/', 'send uses POST to base url');
check(in_array('Authorization: Bearer k1', $seen[0]['headers'], true) && in_array('X-Sender-Id: TEST', $seen[0]['headers'], true), 'auth headers');
check(json_decode($seen[0]['payload'], true) === ['recipients' => '0712345678,0722000111', 'message_text' => 'Hi'], 'json body');
check(strpos($seen[0]['url'], 'k1') === false, 'key not in url');
check($r['message_id'] === 7 && $r['balance_remaining'] === 98 && !isset($r['success']), 'send result');

$seen = [];
check((new Client('T', 'k', ['transport' => fake(200, ['success' => true, 'balance' => 41], $seen)]))->balance() === 41, 'balance');
check(substr($seen[0]['url'], -9) === '/balance/', 'balance url');
$st = (new Client('T', 'k', ['transport' => fake(200, ['success' => true, 'message_id' => 5, 'status' => 'sent'], $seen)]))->messageStatus(5);
check($st['status'] === 'sent' && substr($seen[1]['url'], -15) === '/messages/?id=5', 'message status');

$cases = [400 => E\ValidationException::class, 401 => E\AuthenticationException::class, 402 => E\InsufficientBalanceException::class,
          403 => E\AccountSuspendedException::class, 404 => E\NotFoundException::class, 429 => E\RateLimitException::class, 500 => E\ApiException::class];
foreach ($cases as $code => $cls) {
    $s = [];
    try {
        (new Client('T', 'k', ['transport' => fake($code, ['success' => false, 'error' => 'e', 'required' => 4, 'available' => 1, 'retry_after' => 6], $s)]))->send('0712345678', 'x');
        check(false, "HTTP $code should throw");
    } catch (E\MacraSMSException $e) {
        check(get_class($e) === $cls && $e->getStatus() === $code, "HTTP $code -> $cls");
        if ($e instanceof E\InsufficientBalanceException) { check($e->getRequired() === 4 && $e->getAvailable() === 1, '402 details'); }
        if ($e instanceof E\RateLimitException) { check($e->getRetryAfter() === 6, '429 retry'); }
    }
}
// scheduling (1.1.0)
$sched = ['success' => true, 'scheduled' => true, 'schedule_id' => 41, 'status' => 'scheduled', 'send_at' => '2026-12-25T09:30:00+03:00',
          'sender_id' => 'T', 'total_recipients' => 1, 'segments_per_message' => 1, 'credits_deducted' => 1, 'balance_remaining' => 9];
$seen = [];
$c = new Client('T', 'k', ['transport' => fake(200, $sched, $seen)]);
$r = $c->send('0712345678', 'Hi', '2026-12-25 09:30');
check(json_decode($seen[0]['payload'], true)['send_at'] === '2026-12-25 09:30', 'send_at string passed');
check($r['scheduled'] === true && $r['schedule_id'] === 41 && !isset($r['message_id']), 'scheduled result');
$c->send('0712345678', 'Hi', new DateTimeImmutable('2026-12-25 09:30', new DateTimeZone('Africa/Nairobi')));
check(json_decode($seen[1]['payload'], true)['send_at'] === '2026-12-25T09:30:00+03:00', 'send_at DateTime as ISO');
$c->send('0712345678', 'Hi', 1798180200);
check(json_decode($seen[2]['payload'], true)['send_at'] === '1798180200', 'send_at timestamp');
$c->send('0712345678', 'Hi');
check(!array_key_exists('send_at', json_decode($seen[3]['payload'], true)), 'no send_at by default');
try { $c->send('0712345678', 'Hi', ''); check(false, 'empty send_at throws'); } catch (InvalidArgumentException $e) { check(true, 'empty send_at throws'); }

$one = ['schedule_id' => 41, 'status' => 'queued', 'send_at' => '2026-12-25T09:30:00+03:00', 'message_ids' => [9001]];
$seen = [];
$st = (new Client('T', 'k', ['transport' => fake(200, ['success' => true] + $one, $seen)]))->scheduled(41);
check($st['status'] === 'queued' && $st['message_ids'] === [9001] && substr($seen[0]['url'], -17) === '/scheduled/?id=41', 'scheduled(id)');
$l = (new Client('T', 'k', ['transport' => fake(200, ['success' => true, 'upcoming' => [$one], 'recent' => []], $seen)]))->listScheduled();
check(count($l['upcoming']) === 1 && $l['recent'] === [], 'listScheduled');
$cr = (new Client('T', 'k', ['transport' => fake(200, ['success' => true, 'schedule_id' => 41, 'status' => 'cancelled', 'credits_refunded' => 2, 'balance_remaining' => 50], $seen)]))->cancelScheduled(41);
check($cr['credits_refunded'] === 2 && $seen[2]['method'] === 'POST' && substr($seen[2]['url'], -18) === '/scheduled/cancel/' && json_decode($seen[2]['payload'], true) === ['id' => 41], 'cancelScheduled');
try {
    (new Client('T', 'k', ['transport' => fake(409, ['success' => false, 'error' => 'gone', 'status' => 'queued'], $seen)]))->cancelScheduled(41);
    check(false, '409 throws');
} catch (E\ConflictException $e) {
    check($e->getStatus() === 409 && $e->getCurrentStatus() === 'queued', '409 -> ConflictException');
}

foreach (json_decode(file_get_contents(__DIR__ . '/segment_vectors.json'), true) as $v) {
    check(Client::segments($v['text']) === $v['segments'], 'segments: ' . mb_substr($v['text'], 0, 20));
}
echo $fails ? "$fails of $n checks FAILED\n" : "All $n checks passed\n";
exit($fails ? 1 : 0);
