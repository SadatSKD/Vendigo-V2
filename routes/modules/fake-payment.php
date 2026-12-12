<?php

// Skeleton: pretend payment page for PAYMENT_DRIVER=fake. Member 2 keeps it until the real driver is done.

use App\Integrations\Payment\FakePaymentController;
use Illuminate\Support\Facades\Route;

Route::get('/pay/fake/{tran}', [FakePaymentController::class, 'show'])->name('pay.fake.show');
