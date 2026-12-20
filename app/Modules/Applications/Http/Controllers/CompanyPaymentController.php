<?php

namespace App\Modules\Applications\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use Illuminate\Contracts\View\View;

/** M2-1 Fees and payments (company side) · owner: Member 2 · Mehbub. List built; paying a pending fee and receipts are still to build. */
class CompanyPaymentController extends Controller
{
    public function index(): View
    {
        return view('modules.applications.company-payments-index', ['payments' => Payment::latest()->get()]);
    }
}
