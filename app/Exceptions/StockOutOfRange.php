<?php

namespace App\Exceptions;

use DomainException;

/** A stock change would leave a slot below 0 or above its capacity. */
class StockOutOfRange extends DomainException
{
    public static function for(string $slotCode, int $qty, int $capacity): self
    {
        return new self("Slot {$slotCode}: quantity {$qty} is outside 0..{$capacity}.");
    }
}
