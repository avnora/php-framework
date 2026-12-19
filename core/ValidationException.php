<?php

declare(strict_types=1);

namespace core;

use Exception;

class ValidationException extends Exception
{
    public array $errors = [];

    public function __construct(array $errors, string $message = 'The given data was invalid.', int $code = 422)
    {
        parent::__construct($message, $code);
        $this->errors = $errors;
    }
}
