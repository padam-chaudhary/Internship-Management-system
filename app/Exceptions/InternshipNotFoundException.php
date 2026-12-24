<?php

namespace App\Exceptions;

class InternshipNotFoundException extends ImsException
{
    protected int $status = 404;

    protected string $defaultMessage = 'Internship not found.';
}
