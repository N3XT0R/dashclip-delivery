<?php

declare(strict_types=1);

namespace App\Exceptions\Assignment;

final class InvalidUsageReferenceException extends AssignmentException
{
    /** Identify the invalid input without exposing its contents in the exception. */
    public function __construct(public readonly string $field, public readonly string $translationKey)
    {
        parent::__construct('Invalid assignment usage reference: '.$field);
    }
}
