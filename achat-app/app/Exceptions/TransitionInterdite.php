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

    public static function motifRequis(string $document, string $arrivee): self
    {
        return new self(sprintf(
            'Un motif est obligatoire pour passer le document %s au statut %s.',
            $document,
            $arrivee,
        ));
    }

    public static function statutInconnu(string $document, string $statut): self
    {
        return new self(sprintf(
            'Le statut « %s » n\'existe pas pour le type de document %s.',
            $statut,
            $document,
        ));
    }
}
