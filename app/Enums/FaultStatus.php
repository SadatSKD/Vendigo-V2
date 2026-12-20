<?php

namespace App\Enums;

enum FaultStatus: string
{
    case Reported = 'reported';
    case Assigned = 'assigned';
    case Escalated = 'escalated';
    case Resolved = 'resolved';
    case Closed = 'closed';

    /** Human-readable text for UI. */
    public function label(): string
    {
        return match ($this) {
            self::Reported => 'Reported',
            self::Assigned => 'Assigned',
            self::Escalated => 'Escalated to Vendigo',
            self::Resolved => 'Resolved',
            self::Closed => 'Closed',
        };
    }

    /** Tailwind colour name used by <x-ui.badge>. */
    public function color(): string
    {
        return match ($this) {
            self::Reported => 'blue',
            self::Assigned => 'indigo',
            self::Escalated => 'red',
            self::Resolved => 'green',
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
