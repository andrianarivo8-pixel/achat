<?php

namespace App\Exceptions;

use RuntimeException;

/** Levée lorsqu'une sortie dépasse le stock disponible. */
class StockInsuffisant extends RuntimeException
{
    public static function pour(string $article, string $disponible, string $demande): self
    {
        return new self(sprintf(
            'Stock insuffisant pour %s : disponible %s, demandé %s.',
            $article,
            $disponible,
            $demande,
        ));
    }
}
