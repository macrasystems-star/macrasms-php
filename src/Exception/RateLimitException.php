<?php

declare(strict_types=1);

namespace MacraSMS\Exception;

/** 429: too many requests. Wait getRetryAfter() seconds. */
class RateLimitException extends MacraSMSException
{
    public function getRetryAfter(): ?int
    {
        return isset($this->body['retry_after']) ? (int) $this->body['retry_after'] : null;
    }
}
