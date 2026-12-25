<?php

declare(strict_types=1);

namespace App\Exceptions\Team;

use RuntimeException;

/**
 * A team action that cannot be carried out; the translation key explains why to the person.
 */
abstract class TeamException extends RuntimeException
{
    public function __construct(public readonly string $translationKey)
    {
        parent::__construct($translationKey);
    }
}
