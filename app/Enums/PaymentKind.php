<?php

namespace App\Enums;

enum PaymentKind: string
{
    case ApplicationFee = 'application_fee';
    case RenewalFee = 'renewal_fee';

    /** Human-readable text for UI. */
    public function label(): string
    {
        return match ($this) {
            self::ApplicationFee => 'Application fee',
            self::RenewalFee => 'Renewal fee',
        };
    }

    /** Tailwind colour name used by <x-ui.badge>. */
    public function color(): string
    {
        return match ($this) {
            self::ApplicationFee => 'blue',
            self::RenewalFee => 'indigo',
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
