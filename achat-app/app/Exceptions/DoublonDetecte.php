<?php

namespace App\Exceptions;

use RuntimeException;

/** Levée lorsqu'une opération métier détecte un doublon. */
class DoublonDetecte extends RuntimeException
{
    public static function pour(string $element): self
    {
        return new self(sprintf('Un doublon a été détecté : %s.', $element));
    }
}
