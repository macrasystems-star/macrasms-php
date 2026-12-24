<?php

declare(strict_types=1);

namespace MacraSMS;

use MacraSMS\Exception\AccountSuspendedException;
use MacraSMS\Exception\ApiException;
use MacraSMS\Exception\AuthenticationException;
use MacraSMS\Exception\ConflictException;
use MacraSMS\Exception\InsufficientBalanceException;
use MacraSMS\Exception\NotFoundException;
use MacraSMS\Exception\RateLimitException;
use MacraSMS\Exception\ValidationException;

/**
 * Official PHP SDK for the MacraSMS bulk SMS API (https://macrasms.com).
 *
 *   $sms = new \MacraSMS\Client('MYSENDER', 'your-api-key');
 *   $result = $sms->send('0712345678', 'Hello from MacraSMS');
 */
final class Client
{
    public const VERSION = '1.1.0';
    public const DEFAULT_BASE_URL = 'https://sms.macrasms.com/api/v1/';

    private const ERRORS = [
        400 => ValidationException::class,
        401 => AuthenticationException::class,
        402 => InsufficientBalanceException::class,
        403 => AccountSuspendedException::class,
        404 => NotFoundException::class,
        409 => ConflictException::class,
        429 => RateLimitException::class,
    ];

    /** @var string */
    private $senderId;
    /** @var string */
    private $apiKey;
    /** @var string */
    private $baseUrl;
    /** @var int */
    private $timeout;
    /** @var callable|null fn(string $method, string $url, array $headers, ?string $body): array{0:int,1:string} */
    private $transport;

    public function __construct(string $senderId, string $apiKey, array $options = [])
    {
        if ($senderId === '' || $apiKey === '') {
            throw new \InvalidArgumentException('senderId and apiKey are required');
        }
        $this->senderId = $senderId;
        $this->apiKey = $apiKey;
        $this->baseUrl = rtrim($options['base_url'] ?? self::DEFAULT_BASE_URL, '/') . '/';
        $this->timeout = (int) ($options['timeout'] ?? 30);
        $this->transport = $options['transport'] ?? null;
    }

    /**
     * Queue a message to one number or many, or schedule it with $sendAt.
     *
     * $sendAt: a DateTimeInterface, a Unix timestamp, or a string such as '2026-12-25 09:30'
     * (Kenya time). Credits are taken now and returned if you cancelScheduled() before then.
     * A scheduled reply has scheduled=true, schedule_id and send_at instead of message_id.
     *
     * @param string|string[] $to a number, a comma separated string or an array
     * @param \DateTimeInterface|int|string|null $sendAt
     * @return array{message_id?:int,scheduled?:bool,schedule_id?:int,send_at?:string,status:string,sender_id:string,total_recipients:int,segments_per_message:int,credits_deducted:int,balance_remaining:int}
     */
    public function send($to, string $message, $sendAt = null): array
    {
        $recipients = is_array($to) ? implode(',', array_map(static function ($n) { return trim((string) $n); }, $to)) : trim((string) $to);
        if ($recipients === '') {
            throw new \InvalidArgumentException('at least one recipient is required');
        }
        if ($message === '') {
            throw new \InvalidArgumentException('message is required');
        }
        $params = ['recipients' => $recipients, 'message_text' => $message];
        if ($sendAt !== null) {
            $params['send_at'] = self::sendAtValue($sendAt);
        }
        $d = $this->request('POST', '', $params);
        unset($d['success']);
        return $d;
    }

    /**
     * One scheduled send of this account.
     *
     * @return array{schedule_id:int,status:string,send_at:string,sender_id:string,total_recipients:int,credits:int,message_preview:string,message_ids:int[],error:?string}
     */
    public function scheduled(int $scheduleId): array
    {
        $d = $this->request('GET', 'scheduled/', ['id' => $scheduleId]);
        unset($d['success']);
        return $d;
    }

    /**
     * Scheduled sends: 'upcoming' (still waiting) and 'recent' (finished in the last 30 days).
     *
     * @return array{upcoming:array[],recent:array[]}
     */
    public function listScheduled(): array
    {
        $d = $this->request('GET', 'scheduled/');
        return ['upcoming' => $d['upcoming'] ?? ($d['scheduled'] ?? []), 'recent' => $d['recent'] ?? []];
    }

    /**
     * Cancels a scheduled send that has not gone out yet; its credits are returned.
     * Throws ConflictException when it was already queued or cancelled.
     *
     * @return array{schedule_id:int,status:string,credits_refunded:int,balance_remaining:int}
     */
    public function cancelScheduled(int $scheduleId): array
    {
        $d = $this->request('POST', 'scheduled/cancel/', ['id' => $scheduleId]);
        unset($d['success']);
        return $d;
    }

    /** @param \DateTimeInterface|int|string $v */
    private static function sendAtValue($v): string
    {
        if ($v instanceof \DateTimeInterface) {
            return $v->format('Y-m-d\\TH:i:sP');
        }
        if (is_int($v)) {
            return (string) $v;
        }
        if (is_string($v) && trim($v) !== '') {
            return trim($v);
        }
        throw new \InvalidArgumentException("sendAt must be a DateTimeInterface, a Unix timestamp or a string such as '2026-12-25 09:30' (Kenya time)");
    }

    /** Credits left on the account that owns this sender ID. */
    public function balance(): int
    {
        return (int) $this->request('GET', 'balance/')['balance'];
    }

    /**
     * Status of a message this account sent: pending, sent, partial or failed.
     *
     * @return array{message_id:int,sender_id:string,status:string,total_recipients:int,successful_count:int,failed_count:int,created_at:?string,sent_at:?string}
     */
    public function messageStatus(int $messageId): array
    {
        $d = $this->request('GET', 'messages/', ['id' => $messageId]);
        unset($d['success']);
        return $d;
    }

    /** Number of SMS parts (credits per recipient) for $text. */
    public static function segments(string $text): int
    {
        return Segments::count($text);
    }

    private function request(string $method, string $path, array $params = []): array
    {
        $url = $this->baseUrl . $path;
        $headers = [
            'Authorization: Bearer ' . $this->apiKey,
            'X-Sender-Id: ' . $this->senderId,
            'Accept: application/json',
            'User-Agent: macrasms-php/' . self::VERSION,
        ];
        $body = null;
        if ($method === 'GET') {
            if ($params) {
                $url .= '?' . http_build_query($params);
            }
        } else {
            $headers[] = 'Content-Type: application/json';
            $body = json_encode($params, JSON_UNESCAPED_UNICODE);
        }
        [$status, $raw] = $this->transport
            ? ($this->transport)($method, $url, $headers, $body)
            : $this->curl($method, $url, $headers, $body);

        $data = json_decode($raw === '' ? '{}' : $raw, true);
        if (!is_array($data)) {
            throw new ApiException('MacraSMS returned a non JSON reply (HTTP ' . $status . ')', $status);
        }
        if ($status >= 200 && $status < 300 && !empty($data['success'])) {
            return $data;
        }
        $class = self::ERRORS[$status] ?? ApiException::class;
        throw new $class((string) ($data['error'] ?? 'HTTP ' . $status), $status, $data);
    }

    /** @return array{0:int,1:string} */
    private function curl(string $method, string $url, array $headers, ?string $body): array
    {
        if (!function_exists('curl_init')) {
            throw new ApiException('The PHP curl extension is required');
        }
        $ch = curl_init($url);
        $opts = [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_TIMEOUT => $this->timeout,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_CUSTOMREQUEST => $method,
        ];
        if ($body !== null) {
            $opts[CURLOPT_POSTFIELDS] = $body;
        }
        curl_setopt_array($ch, $opts);
        $raw = curl_exec($ch);
        if ($raw === false) {
            throw new ApiException('Could not reach MacraSMS: ' . curl_error($ch));
        }
        // No curl_close(): it does nothing since PHP 8.0 and prints a deprecation notice on 8.5.
        return [(int) curl_getinfo($ch, CURLINFO_HTTP_CODE), (string) $raw];
    }
}
