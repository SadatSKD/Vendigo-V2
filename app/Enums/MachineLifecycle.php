<?php

namespace App\Enums;

enum MachineLifecycle: string
{
    case Available = 'available';
    case Reserved = 'reserved';
    case Active = 'active';
    case Suspended = 'suspended';
    case Retired = 'retired';

    /** Human-readable text for UI. */
    public function label(): string
    {
        return match ($this) {
            self::Available => 'Available',
            self::Reserved => 'Reserved',
            self::Active => 'Active',
            self::Suspended => 'Suspended',
            self::Retired => 'Retired',
        };
    }

    /** Tailwind colour name used by <x-ui.badge>. */
    public function color(): string
    {
        return match ($this) {
            self::Available => 'blue',
            self::Reserved => 'amber',
            self::Active => 'green',
            self::Suspended => 'gray',
            self::Retired => 'gray',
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
