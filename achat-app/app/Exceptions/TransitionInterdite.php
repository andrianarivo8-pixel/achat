<?php

namespace App\Exceptions;

use RuntimeException;

/** Levée lorsqu'un changement de statut n'est pas autorisé par le workflow. */
class TransitionInterdite extends RuntimeException
{
    public static function pour(string $document, string $depart, string $arrivee): self
    {
        return new self(sprintf(
            'Transition interdite pour %s : %s → %s.',
            $document,
            $depart,
            $arrivee,
        ));
    }
}
