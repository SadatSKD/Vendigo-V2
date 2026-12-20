<?php

namespace App\Enums;

enum Severity: string
{
    case Low = 'low';
    case Medium = 'medium';
    case High = 'high';

    /** Human-readable text for UI. */
    public function label(): string
    {
        return match ($this) {
            self::Low => 'Low',
            self::Medium => 'Medium',
            self::High => 'High',
        };
    }

    /** Tailwind colour name used by <x-ui.badge>. */
    public function color(): string
    {
        return match ($this) {
            self::Low => 'gray',
            self::Medium => 'amber',
            self::High => 'red',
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
