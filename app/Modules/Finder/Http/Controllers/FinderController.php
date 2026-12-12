<?php

namespace App\Modules\Finder\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;

/** M3-1 Public machine finder · owner: Member 3 · Sadat. Stub from the skeleton: replace the bodies, keep authorize() calls. */
class FinderController extends Controller
{
    public function index(): View
    {
        return view('modules.finder.finder-index');
    }

    public function show(string $code): View
    {
        return view('modules.finder.finder-show');
    }
}
