<?php

if (! function_exists('format_montant_ar')) {
    /** Affiche un montant en Ariary sans décimales, par exemple 1 250 000 Ar. */
    function format_montant_ar(int|float|string|null $montant): string
    {
        if ($montant === null || $montant === '') {
            return '—';
        }

        $valeur = (float) $montant;

        if (! is_finite($valeur)) {
            return '—';
        }

        if (class_exists(\NumberFormatter::class)) {
            $formatter = new \NumberFormatter('fr_MG', \NumberFormatter::DECIMAL);
            $formatter->setAttribute(\NumberFormatter::FRACTION_DIGITS, 0);
            $formatter->setAttribute(\NumberFormatter::GROUPING_USED, 1);
            $nombre = $formatter->format($valeur);
        } else {
            $nombre = number_format($valeur, 0, ',', "\u{202F}");
        }

        return $nombre . ' Ar';
    }
}

if (! function_exists('format_date_fr')) {
    /** Affiche une date au format jour/mois/année dans le fuseau de l'application. */
    function format_date_fr(\DateTimeInterface|string|null $date): string
    {
        if ($date === null || $date === '') {
            return '—';
        }

        try {
            $dateTime = $date instanceof \DateTimeInterface
                ? \DateTimeImmutable::createFromInterface($date)
                : new \DateTimeImmutable($date, new \DateTimeZone('Indian/Antananarivo'));
        } catch (\Throwable) {
            return '—';
        }

        return $dateTime
            ->setTimezone(new \DateTimeZone('Indian/Antananarivo'))
            ->format('d/m/Y');
    }
}

if (! function_exists('format_datetime_fr')) {
    /** Affiche une date et une heure au format français dans le fuseau de l'application. */
    function format_datetime_fr(\DateTimeInterface|string|null $date): string
    {
        if ($date === null || $date === '') {
            return '—';
        }

        try {
            $dateTime = $date instanceof \DateTimeInterface
                ? \DateTimeImmutable::createFromInterface($date)
                : new \DateTimeImmutable($date, new \DateTimeZone('Indian/Antananarivo'));
        } catch (\Throwable) {
            return '—';
        }

        return $dateTime
            ->setTimezone(new \DateTimeZone('Indian/Antananarivo'))
            ->format('d/m/Y H:i');
    }
}
