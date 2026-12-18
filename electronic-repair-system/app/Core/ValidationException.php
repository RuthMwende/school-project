<?php
declare(strict_types=1);

namespace App\Core;

use RuntimeException;

/**
 * A business-rule or validation failure that the user can fix
 * (e.g. "Not enough stock", "Amount exceeds balance").
 * Controllers catch it, show the message and send the user back to the form.
 */
class ValidationException extends RuntimeException
{
    /** @param array<string,string> $errors field => message */
    public function __construct(string $message, public readonly array $errors = [])
    {
        parent::__construct($message);
    }
}
