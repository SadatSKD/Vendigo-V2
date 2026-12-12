{{-- Pretend payment page used while PAYMENT_DRIVER=fake. Posts to the same callbacks SSLCommerz would. --}}
<x-public-layout title="Test payment">
    <div class="mx-auto max-w-md">
        <x-ui.alert type="warning" class="mb-6">Test mode: no money moves. This stands in for SSLCommerz.</x-ui.alert>

        <x-ui.card title="Pay {{ number_format((float) $payment->amount, 2) }} {{ $payment->currency }}" subtitle="Transaction {{ $payment->tran_id }}">
            <div class="grid gap-3 sm:grid-cols-2">
                <form method="POST" action="{{ route('pay.success') }}">
                    <input type="hidden" name="tran_id" value="{{ $payment->tran_id }}">
                    <input type="hidden" name="status" value="VALID">
                    <x-ui.button type="submit" size="lg" class="w-full" icon="check">Pay</x-ui.button>
                </form>
                <form method="POST" action="{{ route('pay.fail') }}">
                    <input type="hidden" name="tran_id" value="{{ $payment->tran_id }}">
                    <input type="hidden" name="status" value="FAILED">
                    <x-ui.button type="submit" variant="danger" size="lg" class="w-full">Fail</x-ui.button>
                </form>
            </div>
        </x-ui.card>
    </div>
</x-public-layout>
