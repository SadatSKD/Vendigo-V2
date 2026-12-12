<?php

namespace App\Modules\Company\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;

/** M1-4 Company and operator management · owner: Member 1 · Eeshan. Read-only profile built; the edit form is still to build. */
class CompanyProfileController extends Controller
{
    public function edit(): View
    {
        return view('modules.company.company-profile-edit', ['company' => auth()->user()->ownedReplenisher()->with('owner')->firstOrFail()]);
    }
}
