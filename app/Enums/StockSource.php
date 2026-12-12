<?php

namespace App\Enums;

enum StockSource: string
{
    case Manual = 'manual';
    case Api = 'api';
    case Restock = 'restock';
    case Sale = 'sale';

    /** Human-readable text for UI. */
    public function label(): string
    {
        return match ($this) {
            self::Manual => 'Manual',
            self::Api => 'Machine API',
            self::Restock => 'Restock',
            self::Sale => 'Sale',
        };
    }

    /** Tailwind colour name used by <x-ui.badge>. */
    public function color(): string
    {
        return match ($this) {
            self::Manual => 'gray',
            self::Api => 'blue',
            self::Restock => 'green',
            self::Sale => 'amber',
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
