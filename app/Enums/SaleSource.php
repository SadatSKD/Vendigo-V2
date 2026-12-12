<?php

namespace App\Enums;

enum SaleSource: string
{
    case Simulator = 'simulator';
    case Manual = 'manual';
    case Csv = 'csv';
    case Machine = 'machine';

    /** Human-readable text for UI. */
    public function label(): string
    {
        return match ($this) {
            self::Simulator => 'Simulator',
            self::Manual => 'Manual',
            self::Csv => 'CSV import',
            self::Machine => 'Machine',
        };
    }

    /** Tailwind colour name used by <x-ui.badge>. */
    public function color(): string
    {
        return match ($this) {
            self::Simulator => 'blue',
            self::Manual => 'gray',
            self::Csv => 'indigo',
            self::Machine => 'green',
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
