<?php

namespace App\Services;

use App\Models\Payment;
use Illuminate\Support\Facades\DB;

/**
 * Issues the receipt number RCT-YYYYMMDD-#### for a paid payment (idempotent).
 * Owner: Member 2 (M2-1). The printable receipt page is theirs too.
 */
class ReceiptService
{
    public function issue(Payment $payment): string
    {
        return DB::transaction(function () use ($payment) {
            $payment = Payment::withoutTenancy()->whereKey($payment->id)->lockForUpdate()->firstOrFail();

            if ($payment->receipt_no) {
                return $payment->receipt_no;
            }

            $prefix = 'RCT-'.($payment->paid_at ?? now())->format('Ymd').'-';
            $last = Payment::withoutTenancy()->where('receipt_no', 'like', $prefix.'%')->max('receipt_no');
            $next = $last ? ((int) substr($last, -4)) + 1 : 1;

            $payment->forceFill(['receipt_no' => $prefix.str_pad((string) $next, 4, '0', STR_PAD_LEFT)])->save();

            return $payment->receipt_no;
        });
    }
}
