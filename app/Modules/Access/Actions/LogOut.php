<?php

namespace App\Modules\Access\Actions;

use Illuminate\Support\Facades\Auth;

final class LogOut
{
    public function handle(): void
    {
        Auth::guard('web')->logout();
        session()->invalidate();
        session()->regenerateToken();
    }
}
