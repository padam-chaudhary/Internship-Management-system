<?php

namespace App\Exceptions;

class DuplicateStudentImportException extends ImsException
{
    protected int $status = 409;

    protected string $defaultMessage = 'This student has already been imported.';
}
