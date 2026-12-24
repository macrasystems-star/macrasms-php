<?php

declare(strict_types=1);

namespace MacraSMS\Exception;

/** 404: the message (or scheduled message) does not exist or belongs to another account. */
class NotFoundException extends MacraSMSException
{
}
