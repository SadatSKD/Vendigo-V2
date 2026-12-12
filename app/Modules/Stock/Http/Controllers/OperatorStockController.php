<?php

namespace App\Modules\Stock\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;

/** M1-2 Stock entry (API and manual) · owner: Member 1 · Eeshan. Stub from the skeleton: replace the bodies, keep authorize() calls. */
class OperatorStockController extends Controller
{
    public function index(): View
    {
        return view('modules.stock.operator-stock-index');
    }
}
