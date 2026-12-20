<?php

namespace App\Integrations\Directions;

use App\Integrations\IntegrationLog;

/** Straight line and a made-up ETA (30 km/h). Good enough to build the screens. */
class FakeDirectionsProvider implements DirectionsProvider
{
    public function route(array $origin, array $destination): RoutePlan
    {
        $meters = (int) round($this->haversine($origin, $destination));
        IntegrationLog::write('directions.fake', 'route', compact('origin', 'destination', 'meters'));

        return new RoutePlan(
            $meters,
            (int) round($meters / (30000 / 3600)),
            $this->encode([$origin, $destination]),
            ['Head straight to the machine ('.round($meters / 1000, 1).' km)'],
        );
    }

    public function deepLink(array $destination): string
    {
        return 'https://www.google.com/maps/dir/?api=1&destination='.$destination['lat'].','.$destination['lng'];
    }

    private function haversine(array $a, array $b): float
    {
        $r = 6371000;
        $dLat = deg2rad($b['lat'] - $a['lat']);
        $dLng = deg2rad($b['lng'] - $a['lng']);
        $h = sin($dLat / 2) ** 2 + cos(deg2rad($a['lat'])) * cos(deg2rad($b['lat'])) * sin($dLng / 2) ** 2;

        return 2 * $r * asin(min(1, sqrt($h)));
    }

    /** Google polyline encoding (https://developers.google.com/maps/documentation/utilities/polylinealgorithm). */
    private function encode(array $points): string
    {
        $out = '';
        $prevLat = $prevLng = 0;

        foreach ($points as $p) {
            $lat = (int) round($p['lat'] * 1e5);
            $lng = (int) round($p['lng'] * 1e5);
            $out .= $this->encodeValue($lat - $prevLat).$this->encodeValue($lng - $prevLng);
            [$prevLat, $prevLng] = [$lat, $lng];
        }

        return $out;
    }

    private function encodeValue(int $v): string
    {
        $v = $v < 0 ? ~($v << 1) : $v << 1;
        $s = '';
        while ($v >= 0x20) {
            $s .= chr((0x20 | ($v & 0x1F)) + 63);
            $v >>= 5;
        }

        return $s.chr($v + 63);
    }
}
