<?php

namespace App\Enums;

enum FaultCategory: string
{
    case Minor = 'minor';
    case Hardware = 'hardware';

    /** Human-readable text for UI. */
    public function label(): string
    {
        return match ($this) {
            self::Minor => 'Minor',
            self::Hardware => 'Hardware',
        };
    }

    /** Tailwind colour name used by <x-ui.badge>. */
    public function color(): string
    {
        return match ($this) {
            self::Minor => 'blue',
            self::Hardware => 'red',
        };
    }

    /** value => label, handy for <select> options. */
    public static function options(): array
    {
        return array_column(
            array_map(fn (self $c) => ['value' => $c->value, 'label' => $c->label()], self::cases()),
            'label',
            'value',
        );
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
