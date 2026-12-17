<?php

namespace App\Enums;

enum Role: string
{
    case Admin = 'admin';
    case Replenisher = 'replenisher';
    case Operator = 'operator';
    case User = 'user';

    /** Human-readable text for UI. */
    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Admin',
            self::Replenisher => 'Vend Partner',
            self::Operator => 'Relay Agent',
            self::User => 'User',
        };
    }

    /** Tailwind colour name used by <x-ui.badge>. */
    public function color(): string
    {
        return match ($this) {
            self::Admin => 'purple',
            self::Replenisher => 'blue',
            self::Operator => 'indigo',
            self::User => 'gray',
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
