<?php

namespace App\Enums;

enum FaultType: string
{
    case Jam = 'jam';
    case Display = 'display';
    case Other = 'other';
    case PaymentTerminal = 'payment_terminal';
    case Motor = 'motor';
    case Power = 'power';
    case Connectivity = 'connectivity';
    case Damage = 'damage';

    /** Human-readable text for UI. */
    public function label(): string
    {
        return match ($this) {
            self::Jam => 'Product jam',
            self::Display => 'Display problem',
            self::Other => 'Other',
            self::PaymentTerminal => 'Payment terminal failure',
            self::Motor => 'Motor abnormality',
            self::Power => 'Power problem',
            self::Connectivity => 'Connectivity problem',
            self::Damage => 'Physical damage',
        };
    }

    /** Tailwind colour name used by <x-ui.badge>. */
    public function color(): string
    {
        return match ($this) {
            self::Jam => 'gray',
            self::Display => 'gray',
            self::Other => 'gray',
            self::PaymentTerminal => 'gray',
            self::Motor => 'gray',
            self::Power => 'gray',
            self::Connectivity => 'gray',
            self::Damage => 'gray',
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

    /** Hardware faults are escalated to Vendigo automatically; minor ones stay with the company. */
    public function category(): FaultCategory
    {
        return match ($this) {
            self::Jam, self::Display, self::Other => FaultCategory::Minor,
            default => FaultCategory::Hardware,
        };
    }
}
