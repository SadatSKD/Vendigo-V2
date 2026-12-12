<?php

namespace App\View\Components;

use Illuminate\View\Component;
use Illuminate\View\View;

/** Layout for pages that anyone can open (finder, fault report, operator setup). */
class PublicLayout extends Component
{
    public function __construct(public ?string $title = null) {}

    public function render(): View
    {
        return view('layouts.public');
    }
}
