<?php

declare(strict_types=1);

namespace MacraSMS\Exception;

/** 400: a required parameter is missing or invalid. getDetails() lists what is wrong. */
class ValidationException extends MacraSMSException
{
    /** @return string[] */
    public function getDetails(): array
    {
        return $this->body['details'] ?? [];
    }
}
