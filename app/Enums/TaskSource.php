<?php

namespace App\Enums;

enum TaskSource: string
{
    case Auto = 'auto';
    case Notice = 'notice';
    case Manual = 'manual';

    /** Human-readable text for UI. */
    public function label(): string
    {
        return match ($this) {
            self::Auto => 'Automatic',
            self::Notice => 'From notice',
            self::Manual => 'Manual',
        };
    }

    /** Tailwind colour name used by <x-ui.badge>. */
    public function color(): string
    {
        return match ($this) {
            self::Auto => 'gray',
            self::Notice => 'blue',
            self::Manual => 'gray',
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
