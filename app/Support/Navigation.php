<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\Route;

/**
 * Builds the sidebar for a user from config/navigation.php.
 * Items whose route is not defined yet are returned with enabled = false.
 */
class Navigation
{
    /**
     * @return list<array{label: string, items: list<array{label: string, icon: string, href: ?string, active: bool, enabled: bool}>}>
     */
    public static function sections(?User $user): array
    {
        if (! $user) {
            return [];
        }

        $sections = config('navigation.'.$user->role->value, []);

        return array_map(fn (array $section) => [
            'label' => $section['label'],
            'items' => array_map(self::resolve(...), $section['items']),
        ], $sections);
    }

    /** @return list<array{label: string, icon: string, href: ?string, active: bool, enabled: bool}> */
    public static function common(): array
    {
        return array_map(self::resolve(...), config('navigation.common', []));
    }

    /** First few role items flattened, for the phone bottom bar. */
    public static function primary(?User $user, int $limit = 4): array
    {
        $items = collect(self::sections($user))->flatMap(fn ($s) => $s['items'])->all();

        return array_slice($items, 0, $limit);
    }

    private static function resolve(array $item): array
    {
        $route = $item['route'];
        $enabled = Route::has($route);

        return [
            'label' => $item['label'],
            'icon' => $item['icon'],
            'href' => $enabled ? route($route) : null,
            'enabled' => $enabled,
            'active' => $enabled && request()->routeIs(self::pattern($route, $item['match'] ?? null)),
        ];
    }

    /** "company.machines.index" is also active on company.machines.create/show/edit. */
    private static function pattern(string $route, ?string $match): string
    {
        if ($match) {
            return $match;
        }

        return str_ends_with($route, '.index') ? substr($route, 0, -5).'*' : $route;
    }
}
