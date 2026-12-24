<?php

declare(strict_types=1);

namespace MacraSMS\Exception;

/** 409: the scheduled message can no longer be cancelled. getCurrentStatus() is queued, cancelled or failed. */
class ConflictException extends MacraSMSException
{
    public function getCurrentStatus(): ?string
    {
        return isset($this->body['status']) ? (string) $this->body['status'] : null;
    }
}
