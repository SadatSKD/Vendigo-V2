<?php

namespace App\Enums;

enum ApplicationStatus: string
{
    case Submitted = 'submitted';
    case MoreInfoRequested = 'more_info_requested';
    case Approved = 'approved';
    case Rejected = 'rejected';
    case Paid = 'paid';
    case Cancelled = 'cancelled';

    /** Human-readable text for UI. */
    public function label(): string
    {
        return match ($this) {
            self::Submitted => 'Submitted',
            self::MoreInfoRequested => 'More info requested',
            self::Approved => 'Approved (awaiting payment)',
            self::Rejected => 'Rejected',
            self::Paid => 'Paid',
            self::Cancelled => 'Cancelled',
        };
    }

    /** Tailwind colour name used by <x-ui.badge>. */
    public function color(): string
    {
        return match ($this) {
            self::Submitted => 'blue',
            self::MoreInfoRequested => 'amber',
            self::Approved => 'indigo',
            self::Rejected => 'red',
            self::Paid => 'green',
            self::Cancelled => 'gray',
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
