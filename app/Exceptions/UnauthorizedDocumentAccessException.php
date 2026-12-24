<?php

namespace App\Exceptions;

class UnauthorizedDocumentAccessException extends ImsException
{
    protected int $status = 403;

    protected string $defaultMessage = 'You are not authorized to perform this action.';
}
