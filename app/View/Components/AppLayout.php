<?php

namespace App\View\Components;

use Illuminate\View\Component;
use Illuminate\View\View;

class AppLayout extends Component
{
    /**
     * @param  array<int|string, string>  $crumbs  ['Label' => url, 'Current page'] after "Home"
     */
    public function __construct(public ?string $title = null, public array $crumbs = []) {}

    public function render(): View
    {
        return view('layouts.app');
    }
}
