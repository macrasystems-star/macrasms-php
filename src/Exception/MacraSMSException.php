<?php

declare(strict_types=1);

namespace MacraSMS\Exception;

/** Base class for all MacraSMS errors. getStatus() is the HTTP status (0 for network errors). */
class MacraSMSException extends \RuntimeException
{
    /** @var array */
    protected $body;
    /** @var int */
    protected $status;

    public function __construct(string $message, int $status = 0, array $body = [])
    {
        parent::__construct($message, $status);
        $this->status = $status;
        $this->body = $body;
    }

    public function getStatus(): int
    {
        return $this->status;
    }

    /** The decoded JSON reply from the API. */
    public function getBody(): array
    {
        return $this->body;
    }
}
