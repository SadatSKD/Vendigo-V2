<?php

namespace App\Enums;

enum AllocationStatus: string
{
    case PendingPayment = 'pending_payment';
    case Active = 'active';
    case Expired = 'expired';
    case Suspended = 'suspended';
    case Ended = 'ended';

    /** Human-readable text for UI. */
    public function label(): string
    {
        return match ($this) {
            self::PendingPayment => 'Pending payment',
            self::Active => 'Active',
            self::Expired => 'Expired',
            self::Suspended => 'Suspended',
            self::Ended => 'Ended',
        };
    }

    /** Tailwind colour name used by <x-ui.badge>. */
    public function color(): string
    {
        return match ($this) {
            self::PendingPayment => 'amber',
            self::Active => 'green',
            self::Expired => 'red',
            self::Suspended => 'gray',
            self::Ended => 'gray',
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
