<?php

namespace App\Exceptions;

class CompletionPreconditionsNotMetException extends ImsException
{
    protected int $status = 422;

    protected string $defaultMessage = 'This internship does not meet the completion requirements yet.';
}
