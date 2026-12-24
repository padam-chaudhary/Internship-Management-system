<?php

namespace App\Exceptions;

class JobPortalUnavailableException extends ImsException
{
    protected int $status = 503;

    protected string $defaultMessage = 'Job Portal is currently unavailable, try again later.';
}
