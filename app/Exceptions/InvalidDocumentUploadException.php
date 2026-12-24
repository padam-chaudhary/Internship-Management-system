<?php

namespace App\Exceptions;

class InvalidDocumentUploadException extends ImsException
{
    protected int $status = 422;

    protected string $defaultMessage = 'This document cannot be uploaded.';
}
