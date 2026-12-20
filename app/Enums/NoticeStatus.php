<?php

namespace App\Enums;

enum NoticeStatus: string
{
    case Open = 'open';
    case Acknowledged = 'acknowledged';
    case Closed = 'closed';

    /** Human-readable text for UI. */
    public function label(): string
    {
        return match ($this) {
            self::Open => 'Open',
            self::Acknowledged => 'Acknowledged',
            self::Closed => 'Closed',
        };
    }

    /** Tailwind colour name used by <x-ui.badge>. */
    public function color(): string
    {
        return match ($this) {
            self::Open => 'red',
            self::Acknowledged => 'amber',
            self::Closed => 'gray',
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
