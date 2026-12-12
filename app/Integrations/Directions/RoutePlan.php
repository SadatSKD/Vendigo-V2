<?php

namespace App\Integrations\Directions;

/** A driving route: distance in metres, duration in seconds, Google-encoded polyline, turn-by-turn steps. */
final class RoutePlan
{
    /** @param  list<string>  $steps */
    public function __construct(
        public readonly int $distanceMeters,
        public readonly int $durationSeconds,
        public readonly string $polyline,
        public readonly array $steps = [],
    ) {}
}
