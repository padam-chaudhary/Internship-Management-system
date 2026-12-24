<?php

namespace App\Exceptions;

class InvalidStatusTransitionException extends ImsException
{
    protected int $status = 409;

    protected string $defaultMessage = 'This status change is not allowed.';
}
