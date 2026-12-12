<?php

namespace App\Modules\Access\Actions;

use App\Modules\Access\Exceptions\InvalidCredentials;
use App\Modules\Access\Exceptions\TooManyLoginAttempts;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

final class LogIn
{
    public const MAX_ATTEMPTS = 5;

    public const DECAY_SECONDS = 60;

    /**
     * @throws TooManyLoginAttempts
     * @throws InvalidCredentials
     */
    public function handle(string $email, string $password, string $ip): void
    {
        $email = Str::lower(trim($email));
        $key = 'login:'.$email.'|'.$ip;

        if (RateLimiter::tooManyAttempts($key, self::MAX_ATTEMPTS)) {
            throw new TooManyLoginAttempts(RateLimiter::availableIn($key));
        }

        if (! Auth::guard('web')->attempt(['email' => $email, 'password' => $password])) {
            RateLimiter::hit($key, self::DECAY_SECONDS);

            throw new InvalidCredentials;
        }

        RateLimiter::clear($key);
        session()->regenerate();
    }
}
