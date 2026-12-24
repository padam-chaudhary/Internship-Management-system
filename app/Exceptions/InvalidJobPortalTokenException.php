<?php

namespace App\Exceptions;

class InvalidJobPortalTokenException extends ImsException
{
    protected int $status = 502;

    protected string $defaultMessage = 'Job Portal credentials rejected — check integration settings.';
}
