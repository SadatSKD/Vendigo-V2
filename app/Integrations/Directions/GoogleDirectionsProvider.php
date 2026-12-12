<?php

namespace App\Integrations\Directions;

use LogicException;

/** TODO (Member 3, M3-2): real Google Directions driver. */
class GoogleDirectionsProvider implements DirectionsProvider
{
    public function route(array $origin, array $destination): RoutePlan
    {
        throw new LogicException('GoogleDirectionsProvider is not written yet (Member 3). Set DIRECTIONS_DRIVER=fake.');
    }

    public function deepLink(array $destination): string
    {
        return 'https://www.google.com/maps/dir/?api=1&destination='.$destination['lat'].','.$destination['lng'];
    }
}
