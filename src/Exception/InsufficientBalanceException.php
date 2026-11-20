<?php

declare(strict_types=1);

namespace MacraSMS\Exception;

/** 402: not enough credits. */
class InsufficientBalanceException extends MacraSMSException
{
    public function getRequired(): ?int
    {
        return isset($this->body['required']) ? (int) $this->body['required'] : null;
    }

    public function getAvailable(): ?int
    {
        $v = $this->body['available'] ?? $this->body['balance'] ?? null;
        return $v === null ? null : (int) $v;
    }
}
