<?php

declare(strict_types=1);

namespace App\Exceptions\Account;

use RuntimeException;

/**
 * The account cannot be deleted by its user right now; the translation key explains why.
 */
final class AccountDeletionNotAllowedException extends RuntimeException
{
    public function __construct(public readonly string $translationKey)
    {
        parent::__construct($translationKey);
    }
}
