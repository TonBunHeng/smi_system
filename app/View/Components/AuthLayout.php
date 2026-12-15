<?php

namespace App\View\Components;

use Illuminate\View\Component;
use Illuminate\View\View;

/**
 * The signed-out page shell (sign in, registration, password reset, certificate check):
 * a brand panel and a card holding the heading, status messages, the form and the language switch.
 *
 * Usage: <x-auth-layout :title="__('Sign in')" :subheading="…"> … </x-auth-layout>.
 * The card heading defaults to the title.
 */
class AuthLayout extends Component
{
    public function __construct(public ?string $title = null, public ?string $heading = null, public ?string $subheading = null) {}

    public function render(): View
    {
        return view('layouts.auth');
    }
}
