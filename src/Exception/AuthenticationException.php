<?php

declare(strict_types=1);

namespace MacraSMS\Exception;

/** 401: the sender ID and API key do not match an approved sender ID. */
class AuthenticationException extends MacraSMSException
{
}
