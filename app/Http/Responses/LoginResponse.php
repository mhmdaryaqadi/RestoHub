<?php

namespace App\Http\Responses;

use Filament\Http\Responses\Auth\Contracts\LoginResponse as LoginResponseContract;
use Illuminate\Http\RedirectResponse;
use Livewire\Features\SupportRedirects\Redirector;

class LoginResponse implements LoginResponseContract
{
    public function toResponse($request): RedirectResponse|Redirector
    {
        $role = auth()->user()?->role;

        return match ($role) {
            'cashier' => redirect()->to('/pos'),
            'kitchen' => redirect()->to('/kds'),
            default => redirect()->intended('/admin'),
        };
    }
}
