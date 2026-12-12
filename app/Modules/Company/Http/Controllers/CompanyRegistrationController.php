<?php

namespace App\Modules\Company\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;

/** M1-4 Company and operator management · owner: Member 1 · Eeshan. Stub from the skeleton: replace the bodies, keep authorize() calls. */
class CompanyRegistrationController extends Controller
{
    public function create(): View
    {
        return view('modules.company.register-replenisher');
    }
}
