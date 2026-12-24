<?php

namespace App\Exceptions;

class StudentSyncFailedException extends ImsException
{
    protected int $status = 502;

    protected string $defaultMessage = 'Student data from the Job Portal could not be processed.';
}
