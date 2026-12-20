<?php

namespace App\Enums;

enum OperationalStatus: string
{
    case Normal = 'normal';
    case NeedsRestocking = 'needs_restocking';
    case OutOfStock = 'out_of_stock';
    case Offline = 'offline';

    /** Human-readable text for UI. */
    public function label(): string
    {
        return match ($this) {
            self::Normal => 'Normal',
            self::NeedsRestocking => 'Needs restocking',
            self::OutOfStock => 'Out of stock',
            self::Offline => 'Offline',
        };
    }

    /** Tailwind colour name used by <x-ui.badge>. */
    public function color(): string
    {
        return match ($this) {
            self::Normal => 'green',
            self::NeedsRestocking => 'amber',
            self::OutOfStock => 'red',
            self::Offline => 'gray',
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
