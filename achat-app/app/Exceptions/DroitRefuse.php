<?php

namespace App\Exceptions;

use RuntimeException;

/** Levée lorsqu'un utilisateur ne possède pas le droit métier requis. */
class DroitRefuse extends RuntimeException
{
    public static function pour(string $droit): self
    {
        return new self(sprintf('Accès refusé : le droit « %s » est requis.', $droit));
    }
}
