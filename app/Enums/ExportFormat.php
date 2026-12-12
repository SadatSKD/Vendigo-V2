<?php

namespace App\Enums;

enum ExportFormat: string
{
    case Csv = 'csv';
    case Sheets = 'sheets';

    /** Human-readable text for UI. */
    public function label(): string
    {
        return match ($this) {
            self::Csv => 'CSV',
            self::Sheets => 'Google Sheets',
        };
    }

    /** Tailwind colour name used by <x-ui.badge>. */
    public function color(): string
    {
        return match ($this) {
            self::Csv => 'gray',
            self::Sheets => 'green',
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
