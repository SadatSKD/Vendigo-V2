<?php

namespace App\Integrations\Directions;

/**
 * Directions seam. Owner of the real driver (Google Directions): Member 3.
 * Points are ['lat' => float, 'lng' => float].
 */
interface DirectionsProvider
{
    /** @param  array{lat: float, lng: float}  $origin  @param  array{lat: float, lng: float}  $destination */
    public function route(array $origin, array $destination): RoutePlan;

    /** A link that opens turn-by-turn navigation in the phone's maps app. */
    public function deepLink(array $destination): string;
}
