<?php

namespace App\Exceptions;

use Exception;

/**
 * Base class for every domain exception (docs/error-handling.md §1).
 * The central handler in bootstrap/app.php turns these into the standard
 * JSON error shape (or a redirect-back for normal web requests).
 */
class ImsException extends Exception
{
    protected int $status = 500;

    protected string $defaultMessage = 'An error occurred.';

    /** @var array<string, array<int, string>> */
    protected array $errors = [];

    public function __construct(?string $message = null, array $errors = [], ?\Throwable $previous = null)
    {
        $this->errors = $errors;
        parent::__construct($message ?? $this->defaultMessage, 0, $previous);
    }

    public function status(): int
    {
        return $this->status;
    }

    public function errors(): array
    {
        return $this->errors;
    }
}
