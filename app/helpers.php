<?php

declare(strict_types=1);

use App\Services\Settings\AppSettings;

if (! function_exists('settings')) {
    /**
     * Retrieve application settings.
     *
     * @param  string  $key
     * @return mixed|AppSettings
     */
    function settings($key = null, mixed $default = null)
    {
        if ($key === null) {
            return app(AppSettings::class);
        }

        return app(AppSettings::class)->get($key, $default);
    }
}

if (! function_exists('duree_heures_minutes')) {
    /**
     * Formate une durée stockée en minutes au format « HHhMM » d'affichage.
     *
     * Toutes les durées du domaine « Demandes d'intervention & interventions »
     * sont des entiers minutes (le legacy les stockait en TIME, type qui sature
     * à 838:59:59 et fait de l'arithmétique horaire, pas de durée).
     *
     * Les valeurs négatives sont légitimes — le legacy gère explicitement des
     * temps négatifs pour les régularisations — et sont rendues avec leur signe
     * en tête (« -1h30 »), jamais en propageant le signe aux minutes.
     */
    function duree_heures_minutes(?int $minutes): string
    {
        if ($minutes === null) {
            return '—';
        }

        $signe = $minutes < 0 ? '-' : '';
        $absolu = abs($minutes);

        return sprintf('%s%dh%02d', $signe, intdiv($absolu, 60), $absolu % 60);
    }
}
