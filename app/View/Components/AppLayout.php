<?php

namespace App\View\Components;

use Illuminate\View\Component;
use Illuminate\View\View;

/**
 * The signed-in page shell: sidebar, header, main area and footer.
 *
 * Usage: <x-app-layout :title="__('Programs')"> … </x-app-layout>, with an optional
 * <x-slot:header> for the page heading (defaults to a heading with the title).
 */
class AppLayout extends Component
{
    public function __construct(public ?string $title = null, public ?string $mainclass = null) {}

    public function render(): View
    {
        return view('layouts.app');
    }
}
