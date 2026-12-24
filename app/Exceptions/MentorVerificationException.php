<?php

namespace App\Exceptions;

class MentorVerificationException extends ImsException
{
    protected int $status = 409;

    protected string $defaultMessage = 'Mentor verification cannot be performed in the current state.';
}
